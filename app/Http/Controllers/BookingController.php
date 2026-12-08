<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\CustomerNotificationLog;
use App\Models\Customer;
use App\Models\PaymentMethod;
use App\Models\BookingPayment;
use App\Models\BookingRefund;
use App\Models\Quotation;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\Vehicle;
use App\Models\VehicleVariant;
use App\Models\VehicleReservation;
use App\Enums\VehicleStatus;
use App\Services\AuditLogger;
use App\Services\DocumentNumberService;
use App\Services\PdfDocumentService;
use App\Services\CustomerNotificationService;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use App\Services\DecimalAmount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BookingController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('sales.view'), 403);

        $bookings = Booking::query()->with(['customer', 'vehicle.variant.vehicleModel.brand'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.$request->string('search')->trim().'%';
                $q->where(function ($search) use ($term) {
                    $search->where('booking_number', 'like', $term)
                        ->orWhereHas('customer', fn ($c) => $c->where('phone', 'like', $term)
                            ->orWhere('first_name', 'like', $term));
                });
            })
            ->latest()->paginate(25)->withQueryString();

        return Inertia::render('Sales/Bookings/Index', [
            'bookings' => $bookings,
            'filters' => $request->only('status', 'search'),
            'customers' => Customer::query()->where('is_active', true)->orderBy('first_name')->limit(500)->get(['id', 'first_name', 'last_name', 'business_name', 'phone']),
            'vehicles' => Vehicle::query()->with('variant.vehicleModel.brand')->where('status', VehicleStatus::IN_STOCK)->orderBy('chassis_number')->limit(500)->get(['id', 'vehicle_variant_id', 'chassis_number', 'vin', 'status']),
            'paymentMethods' => PaymentMethod::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'requires_reference']),
            'quotations' => Quotation::query()->with('items')
                ->whereIn('status', ['approved', 'accepted'])
                ->whereDate('valid_until', '>=', now()->toDateString())
                ->latest()->get(['id', 'quotation_number', 'customer_id', 'valid_until', 'grand_total']),
        ]);
    }

    public function store(
        StoreBookingRequest $request,
        DocumentNumberService $numbers,
        AuditLogger $audit,
    ): RedirectResponse {
        $booking = DB::transaction(function () use ($request, $numbers, $audit) {
            $data = $request->validated();
            $vehicle = Vehicle::query()->lockForUpdate()->findOrFail($data['vehicle_id']);
            abort_unless($vehicle->status === VehicleStatus::IN_STOCK, 422,
                'This vehicle is not available for booking.');

            $activeReservation = VehicleReservation::query()
                ->where('vehicle_id', $vehicle->id)
                ->whereIn('status', ['reserved', 'allocated'])
                ->where(function ($q) {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->lockForUpdate()
                ->exists();

            abort_if($activeReservation, 422, 'This vehicle already has an active reservation.');

            if (! empty($data['quotation_id'])) {
                $quotation = Quotation::query()->lockForUpdate()->findOrFail($data['quotation_id']);
                abort_unless($quotation->customer_id === $data['customer_id'], 422,
                    'Quotation customer does not match booking customer.');
                abort_unless(in_array($quotation->status, ['approved', 'accepted'], true), 422,
                    'Only an approved quotation can be converted to a booking.');
                abort_if($quotation->valid_until->lt(today()), 422, 'Quotation has expired.');
            }

            $vehiclePrice = DecimalAmount::toMinor($data['vehicle_price']);
            $discount = DecimalAmount::toMinor($data['discount_amount'] ?? 0);
            $tax = DecimalAmount::toMinor($data['tax_amount']);
            abort_if($discount > $vehiclePrice, 422, 'Discount cannot exceed vehicle price.');
            $total = $vehiclePrice - $discount + $tax;
            $advanceRequired = DecimalAmount::toMinor($data['advance_required']);
            $advanceReceived = DecimalAmount::toMinor($data['advance_received']);
            abort_if($advanceReceived > $total, 422, 'Advance cannot exceed booking total.');
            abort_if($advanceRequired > $total, 422, 'Required advance cannot exceed booking total.');

            $booking = Booking::create([
                'booking_number' => $numbers->next('booking', 'BKG-'),
                'quotation_id' => $data['quotation_id'] ?? null,
                'customer_id' => $data['customer_id'],
                'vehicle_id' => $vehicle->id,
                'booking_date' => $data['booking_date'],
                'expected_delivery_date' => $data['expected_delivery_date'] ?? null,
                'status' => 'confirmed',
                'vehicle_price' => DecimalAmount::fromMinor($vehiclePrice),
                'discount_amount' => DecimalAmount::fromMinor($discount),
                'tax_amount' => DecimalAmount::fromMinor($tax),
                'on_road_total' => DecimalAmount::fromMinor($total),
                'advance_required' => DecimalAmount::fromMinor($advanceRequired),
                'advance_received' => DecimalAmount::fromMinor($advanceReceived),
                'balance_due' => DecimalAmount::fromMinor($total - $advanceReceived),
                'created_by' => $request->user()->id,
            ]);

            VehicleReservation::create([
                'vehicle_id' => $vehicle->id,
                'customer_id' => $booking->customer_id,
                'booking_id' => $booking->id,
                'reserved_from' => now(),
                'expires_at' => null,
                'status' => 'reserved',
                'reserved_by' => $request->user()->id,
            ]);

            $vehicle->update(['status' => VehicleStatus::RESERVED]);

            if ($advanceReceived > 0) {
                $payment = BookingPayment::create([
                    'booking_id' => $booking->id,
                    'receipt_number' => $numbers->next('booking_payment', 'BPR-'),
                    'payment_date' => now()->toDateString(),
                    'amount' => DecimalAmount::fromMinor($advanceReceived),
                    'payment_method_id' => $data['payment_method_id'],
                    'transaction_reference' => $data['transaction_reference'] ?? null,
                    'status' => 'recorded',
                    'recorded_by' => $request->user()->id,
                ]);
                $audit->record('booking.advance_received', $payment, [], $payment->toArray());
            }

            $audit->record('booking.created', $booking, [], $booking->toArray());

            return $booking;
        });

        return to_route('bookings.show', $booking)->with('success', 'Vehicle booking created.');
    }

    public function show(Request $request, Booking $booking): Response
    {
        abort_unless($request->user()->can('sales.view'), 403);
        $booking->load([
            'customer', 'quotation.items', 'vehicle.variant.vehicleModel.brand',
            'payments.paymentMethod', 'salesOrder',
        ]);

        return Inertia::render('Sales/Bookings/Show', [
            'booking' => $booking,
            'paymentMethods' => PaymentMethod::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'requires_reference']),
        ]);
    }

    public function downloadAdvanceReceiptPdf(
        Request $request,
        Booking $booking,
        BookingPayment $payment,
        PdfDocumentService $documents,
    ) {
        abort_unless($request->user()->can('sales.view'), 403);
        abort_unless((int) $payment->booking_id === (int) $booking->id, 404);
        abort_unless($payment->status === 'recorded', 422, 'Only recorded payments have an issued receipt.');
        $booking->load(['customer', 'vehicle.variant.vehicleModel.brand']);
        $payment->load('paymentMethod');
        $path = $documents->store(
            'documents.sales.advance-receipt',
            ['booking' => $booking, 'payment' => $payment],
            'generated-documents/advance-receipts',
        );
        return Storage::disk('local')->download(
            $path,
            $payment->receipt_number.'.pdf',
            ['Content-Type' => 'application/pdf'],
        );
    }

    public function sendAdvanceReceiptPdfViaWhatsApp(
        Request $request,
        Booking $booking,
        BookingPayment $payment,
        PdfDocumentService $documents,
        CustomerNotificationService $notifications,
    ): RedirectResponse {
        abort_unless($request->user()->can('sales.view'), 403);
        abort_unless((int) $payment->booking_id === (int) $booking->id, 404);
        abort_unless($payment->status === 'recorded', 422, 'Only recorded payments have an issued receipt.');
        $booking->load(['customer', 'vehicle.variant.vehicleModel.brand']);
        $payment->load('paymentMethod');
        $generatedPath = $documents->store(
            'documents.sales.advance-receipt',
            ['booking' => $booking, 'payment' => $payment],
            'generated-documents/advance-receipts',
        );
        $whatsappPath = 'whatsapp-documents/advance-receipts/'.Str::uuid().'.pdf';
        $disk = Storage::disk('local');

        try {
            if (! $disk->copy($generatedPath, $whatsappPath)) {
                throw new \RuntimeException('Unable to prepare the advance receipt PDF for WhatsApp delivery.');
            }
            $customerName = trim(($booking->customer->first_name ?? '').' '.($booking->customer->last_name ?? ''));
            $log = $notifications->queueDocument(
                $booking->customer_id,
                'booking_advance_receipt_document',
                [
                    'customer_name' => $customerName ?: ($booking->customer->business_name ?? 'Customer'),
                    'document_number' => $payment->receipt_number,
                    'booking_number' => $booking->booking_number,
                ],
                $whatsappPath,
                $payment->receipt_number.'.pdf',
                'Advance receipt '.$payment->receipt_number,
                'booking-payment:'.$payment->id.':advance-receipt:'.($payment->updated_at?->timestamp ?? $payment->id),
            );
            if (data_get($log->metadata, 'document.path') !== $whatsappPath) {
                $disk->delete($whatsappPath);
            }
        } catch (\Throwable $exception) {
            $disk->delete($whatsappPath);
            throw $exception;
        }
        return back()->with('success', 'Advance receipt PDF queued for WhatsApp delivery. Delivery requires the customer’s active WhatsApp consent.');
    }

    public function allocate(Request $request, Booking $booking, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()->can('sales.allocate'), 403);

        DB::transaction(function () use ($request, $booking, $audit) {
            $lockedBooking = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            abort_unless($lockedBooking->status === 'confirmed', 422, 'Only confirmed bookings can be allocated.');

            $vehicle = Vehicle::query()->lockForUpdate()->findOrFail($lockedBooking->vehicle_id);
            abort_unless($vehicle->status === VehicleStatus::RESERVED, 422, 'Booked vehicle is not reserved.');

            $reservation = VehicleReservation::query()
                ->where('booking_id', $lockedBooking->id)
                ->where('status', 'reserved')
                ->lockForUpdate()
                ->firstOrFail();

            $reservation->update(['status' => 'allocated']);
            $vehicle->update(['status' => VehicleStatus::ALLOCATED]);
            $lockedBooking->update(['status' => 'allocated']);

            $audit->record('booking.vehicle_allocated', $lockedBooking,
                ['status' => 'confirmed'], ['status' => 'allocated', 'vehicle_id' => $vehicle->id]);
        });

        return back()->with('success', 'Vehicle allocated to booking.');
    }

    public function cancel(Request $request, Booking $booking, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()->can('sales.cancel'), 403);
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:8', 'max:1000'],
            'refund_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method_id' => [
                'nullable', 'integer', Rule::exists('payment_methods', 'id')->where('is_active', true),
                Rule::requiredIf(fn () => (float) $request->input('refund_amount', 0) > 0),
            ],
            'transaction_reference' => [
                'nullable', 'string', 'max:120',
                Rule::requiredIf(fn () => (float) $request->input('refund_amount', 0) > 0
                    && PaymentMethod::query()->whereKey($request->input('payment_method_id'))
                        ->where('is_active', true)->value('requires_reference')),
            ],
        ]);

        DB::transaction(function () use ($request, $booking, $data, $audit) {
            $lockedBooking = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            abort_unless(in_array($lockedBooking->status, ['confirmed', 'allocated'], true),
                422, 'This booking cannot be cancelled in its current status.');

            $originalStatus = $lockedBooking->status;
            $paid = DecimalAmount::toMinor($lockedBooking->advance_received);
            $refund = DecimalAmount::toMinor($data['refund_amount'] ?? 0);
            abort_if($refund > $paid, 422, 'Refund cannot exceed recorded booking advances.');
            if ($refund > 0) {
                abort_unless(! empty($data['payment_method_id']), 422, 'Select the refund payment method.');
                BookingRefund::create([
                    'booking_id' => $lockedBooking->id,
                    'refund_number' => app(DocumentNumberService::class)->next('booking_refund', 'BRF-'),
                    'amount' => DecimalAmount::fromMinor($refund),
                    'refund_date' => now()->toDateString(),
                    'payment_method_id' => $data['payment_method_id'],
                    'transaction_reference' => $data['transaction_reference'] ?? null,
                    'reason' => $data['reason'],
                    'status' => 'pending_approval',
                    'recorded_by' => $request->user()->id,
                ]);
            }

            $lockedBooking->update([
                'status' => 'cancelled',
                'cancellation_reason' => $data['reason'],
                'cancelled_by' => $request->user()->id,
                'cancelled_at' => now(),
            ]);

            VehicleReservation::query()->where('booking_id', $lockedBooking->id)
                ->whereIn('status', ['reserved', 'allocated'])
                ->update([
                    'status' => 'released',
                    'released_at' => now(),
                    'release_reason' => 'Booking cancelled',
                ]);

            $vehicle = Vehicle::query()->lockForUpdate()->findOrFail($lockedBooking->vehicle_id);
            if (in_array($vehicle->status, [VehicleStatus::RESERVED, VehicleStatus::ALLOCATED], true)) {
                $vehicle->update(['status' => VehicleStatus::IN_STOCK]);
            }

            $audit->record('booking.cancelled', $lockedBooking,
                ['status' => $originalStatus], ['status' => 'cancelled', 'reason' => $data['reason']]);
        });

        return back()->with('success', 'Booking cancelled. Any refund is recorded for approval.');
    }

    public function convertToSalesOrder(Request $request, Booking $booking, DocumentNumberService $numbers, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()->can('sales.create'), 403);

        $order = DB::transaction(function () use ($request, $booking, $numbers, $audit) {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            abort_unless(in_array($locked->status, ['confirmed', 'allocated'], true), 422,
                'Only active bookings can become sales orders.');
            abort_if($locked->salesOrder()->exists(), 422, 'A sales order already exists for this booking.');

            $vehicle = Vehicle::query()->lockForUpdate()->findOrFail($locked->vehicle_id);
            abort_unless(in_array($vehicle->status, [VehicleStatus::RESERVED, VehicleStatus::ALLOCATED], true),
                422, 'The booked vehicle is no longer held for this booking.');

            $order = SalesOrder::create([
                'sales_order_number' => $numbers->next('sales_order', 'SO-'),
                'booking_id' => $locked->id,
                'customer_id' => $locked->customer_id,
                'vehicle_id' => $locked->vehicle_id,
                'status' => 'pending_delivery',
                'order_date' => now()->toDateString(),
                'subtotal' => $locked->vehicle_price,
                'discount_total' => $locked->discount_amount,
                'tax_total' => $locked->tax_amount,
                'grand_total' => $locked->on_road_total,
                'created_by' => $request->user()->id,
            ]);

            $order->items()->create([
                'vehicle_variant_id' => $vehicle->vehicle_variant_id,
                'description' => 'EV vehicle sale — '.$vehicle->chassis_number,
                'quantity' => 1,
                'unit_price' => $locked->vehicle_price,
                'discount_amount' => $locked->discount_amount,
                'tax_rate' => 0,
                'tax_amount' => $locked->tax_amount,
                'line_total' => $locked->on_road_total,
            ]);

            $locked->update(['status' => 'sales_order_created']);
            $audit->record('sales_order.created', $order, [], $order->toArray());

            return $order;
        });

        return back()->with('success', "Sales order {$order->sales_order_number} created.");
    }

    public function downloadProformaInvoicePdf(
        Request $request,
        SalesOrder $salesOrder,
        PdfDocumentService $documents,
    ) {
        abort_unless($request->user()->can('sales.view'), 403);
        $salesOrder->load(['customer', 'vehicle.variant.vehicleModel.brand', 'items', 'booking.payments.paymentMethod']);
        $path = $documents->store(
            'documents.sales.proforma-invoice',
            ['salesOrder' => $salesOrder],
            'generated-documents/proforma-invoices',
        );

        return Storage::disk('local')->download(
            $path,
            'PROFORMA-'.$salesOrder->sales_order_number.'.pdf',
            ['Content-Type' => 'application/pdf'],
        );
    }

    public function sendProformaInvoiceViaWhatsApp(
        Request $request,
        SalesOrder $salesOrder,
        PdfDocumentService $documents,
        CustomerNotificationService $notifications,
    ): RedirectResponse {
        abort_unless($request->user()->can('sales.view'), 403);
        $salesOrder->load(['customer', 'vehicle.variant.vehicleModel.brand', 'items', 'booking.payments.paymentMethod']);
        $generatedPath = $documents->store(
            'documents.sales.proforma-invoice',
            ['salesOrder' => $salesOrder],
            'generated-documents/proforma-invoices',
        );
        $whatsappPath = 'whatsapp-documents/proforma-invoices/'.Str::uuid().'.pdf';
        $disk = Storage::disk('local');

        try {
            if (! $disk->copy($generatedPath, $whatsappPath)) {
                throw new \\RuntimeException('Unable to prepare the proforma invoice PDF for WhatsApp delivery.');
            }
            $customerName = trim(($salesOrder->customer->first_name ?? '').' '.($salesOrder->customer->last_name ?? ''));
            $log = $notifications->queueDocument(
                $salesOrder->customer_id,
                'proforma_invoice_document',
                [
                    'customer_name' => $customerName ?: ($salesOrder->customer->business_name ?? 'Customer'),
                    'document_number' => 'PF-'.$salesOrder->sales_order_number,
                ],
                $whatsappPath,
                'PROFORMA-'.$salesOrder->sales_order_number.'.pdf',
                'Proforma invoice PF-'.$salesOrder->sales_order_number,
                'proforma-invoice:'.$salesOrder->id.':pdf:'.($salesOrder->updated_at?->timestamp ?? $salesOrder->id),
            );
            if (data_get($log->metadata, 'document.path') !== $whatsappPath) {
                $disk->delete($whatsappPath);
            }
        } catch (\\Throwable $exception) {
            $disk->delete($whatsappPath);
            throw $exception;
        }

        return back()->with('success', 'Proforma invoice PDF queued for WhatsApp delivery. Delivery requires the customer’s active WhatsApp consent.');
    }

}
