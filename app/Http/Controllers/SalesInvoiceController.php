<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\SalesInvoice;
use App\Models\CustomerNotificationLog;
use App\Models\SalesInvoiceLine;
use App\Models\SalesOrder;
use App\Models\PaymentMethod;
use App\Models\Vehicle;
use App\Enums\VehicleStatus;
use App\Services\AuditLogger;
use App\Services\DecimalAmount;
use App\Services\DocumentNumberService;
use App\Services\PdfDocumentService;
use App\Services\CustomerNotificationService;
use Illuminate\Support\Str;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SalesInvoiceController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('sales-invoices.view'), 403);
        $invoices = SalesInvoice::with(['customer', 'vehicle'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->latest('invoice_date')->paginate(25)->withQueryString();

        return Inertia::render('Sales/Invoices/Index', ['invoices' => $invoices]);
    }

    public function issue(Request $request, SalesOrder $salesOrder, DocumentNumberService $numbers, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()->can('sales-invoices.issue'), 403);

        $invoice = DB::transaction(function () use ($request, $salesOrder, $numbers, $audit) {
            $order = SalesOrder::query()->lockForUpdate()->findOrFail($salesOrder->id);
            abort_unless(in_array($order->status, ['pending_delivery', 'pdi_in_progress'], true), 422,
                'Sales order is not ready for invoicing.');
            abort_if(SalesInvoice::where('sales_order_id', $order->id)->exists(), 422,
                'An invoice already exists for this sales order.');

            $booking = Booking::query()->lockForUpdate()->findOrFail($order->booking_id);
            $pdiPassed = \App\Models\VehiclePdi::where('sales_order_id', $order->id)
                ->where('status', 'passed')->exists();
            abort_unless($pdiPassed, 422, 'A passed PDI is required before invoice issuance.');

            $vehicle = Vehicle::query()->lockForUpdate()->findOrFail($order->vehicle_id);
            abort_unless(in_array($vehicle->status, [VehicleStatus::RESERVED, VehicleStatus::ALLOCATED], true),
                422, 'Vehicle is not held for this sales order.');

            $total = DecimalAmount::toMinor($order->grand_total);
            $received = DecimalAmount::toMinor($booking->advance_received);
            $balance = max(0, $total - $received);

            $customer = $booking->customer;
            $invoice = SalesInvoice::create([
                'invoice_number' => $numbers->next('sales_invoice', 'INV-'),
                'sales_order_id' => $order->id,
                'booking_id' => $booking->id,
                'customer_id' => $booking->customer_id,
                'vehicle_id' => $vehicle->id,
                'invoice_date' => now()->toDateString(),
                'status' => $balance === 0 ? 'paid' : ($received > 0 ? 'partially_paid' : 'issued'),
                'subtotal' => $order->subtotal,
                'discount_total' => $order->discount_total,
                'taxable_total' => $order->subtotal,
                'cgst_total' => 0,
                'sgst_total' => 0,
                'igst_total' => 0,
                'cess_total' => 0,
                'grand_total' => $order->grand_total,
                'amount_received' => DecimalAmount::fromMinor($received),
                'balance_due' => DecimalAmount::fromMinor($balance),
                'billing_snapshot' => [
                    'customer_name' => trim(($customer->first_name ?? '').' '.($customer->last_name ?? '')),
                    'phone' => $customer->phone ?? null,
                    'address' => $customer->address ?? null,
                    'gstin' => $customer->gstin ?? null,
                    'vehicle_chassis_number' => $vehicle->chassis_number,
                ],
                'issued_by' => $request->user()->id,
                'issued_at' => now(),
            ]);

            SalesInvoiceLine::create([
                'sales_invoice_id' => $invoice->id,
                'description' => 'Electric vehicle — '.$vehicle->chassis_number,
                'quantity' => 1,
                'unit_price' => $order->subtotal,
                'discount_amount' => $order->discount_total,
                'taxable_value' => $order->subtotal,
                'tax_rate' => 0,
                'cgst_amount' => 0,
                'sgst_amount' => 0,
                'igst_amount' => 0,
                'cess_amount' => 0,
                'line_total' => $order->grand_total,
            ]);

            $order->update(['status' => 'invoiced']);
            $audit->record('sales_invoice.issued', $invoice, [], $invoice->toArray());

            return $invoice;
        });

        return to_route('sales-invoices.show', $invoice)->with('success', 'Sales invoice issued.');
    }

    public function downloadPdf(Request $request, SalesInvoice $salesInvoice, PdfDocumentService $documents)
    {
        abort_unless($request->user()->can('sales-invoices.view'), 403);

        $salesInvoice->load(['customer', 'vehicle', 'lines']);
        $path = $documents->store(
            'documents.sales.invoice',
            ['invoice' => $salesInvoice],
            'generated-documents/sales-invoices',
        );

        return Storage::disk('local')->download(
            $path,
            $salesInvoice->invoice_number.'.pdf',
            ['Content-Type' => 'application/pdf'],
        );
    }

    public function sendPdfViaWhatsApp(
        Request $request,
        SalesInvoice $salesInvoice,
        PdfDocumentService $documents,
        CustomerNotificationService $notifications,
    ): RedirectResponse {
        abort_unless($request->user()->can('sales-invoices.view'), 403);

        $salesInvoice->load(['customer', 'vehicle', 'lines']);
        $generatedPath = $documents->store(
            'documents.sales.invoice',
            ['invoice' => $salesInvoice],
            'generated-documents/sales-invoices',
        );
        $whatsappPath = 'whatsapp-documents/sales-invoices/'.Str::uuid().'.pdf';
        $disk = Storage::disk('local');

        try {
            if (! $disk->copy($generatedPath, $whatsappPath)) {
                throw new \RuntimeException('Unable to prepare the invoice PDF for WhatsApp delivery.');
            }

            $log = $notifications->queueDocument(
                $salesInvoice->customer_id,
                'sales_invoice_document',
                [
                    'document_number' => $salesInvoice->invoice_number,
                    'customer_name' => trim(($salesInvoice->customer->first_name ?? '').' '.($salesInvoice->customer->last_name ?? '')),
                ],
                $whatsappPath,
                $salesInvoice->invoice_number.'.pdf',
                'Sales invoice '.$salesInvoice->invoice_number,
                'sales-invoice:'.$salesInvoice->id.':pdf:'.($salesInvoice->updated_at?->timestamp ?? $salesInvoice->id),
            );

            if (data_get($log->metadata, 'document.path') !== $whatsappPath) {
                $disk->delete($whatsappPath);
            }
        } catch (\Throwable $exception) {
            $disk->delete($whatsappPath);
            throw $exception;
        }

        return back()->with('success', 'Sales invoice PDF queued for WhatsApp delivery. Delivery requires the customer’s active WhatsApp consent.');
    }

    public function show(Request $request, SalesInvoice $salesInvoice): Response
    {
        abort_unless($request->user()->can('sales-invoices.view'), 403);
        $salesInvoice->load(['customer', 'vehicle', 'lines', 'receipts.paymentMethod']);

        $whatsappDeliveries = CustomerNotificationLog::query()
            ->where('customer_id', $salesInvoice->customer_id)
            ->whereHas('template', fn ($query) => $query->where('code', 'sales_invoice_document'))
            ->where('metadata->document->filename', $salesInvoice->invoice_number.'.pdf')
            ->latest('id')
            ->limit(10)
            ->get(['id', 'status', 'provider_reference', 'failure_reason', 'scheduled_at', 'sent_at', 'delivered_at', 'read_at', 'attempts', 'created_at', 'retry_of_notification_id', 'metadata']);
        $whatsappDelivery = $whatsappDeliveries->first();

        return Inertia::render('Sales/Invoices/Show', [
            'invoice' => $salesInvoice,
            'whatsappDelivery' => $whatsappDelivery,
            'whatsappDeliveries' => $whatsappDeliveries,
            'canRetryWhatsApp' => $request->user()->can('notifications.logs.retry'),
            'paymentMethods' => PaymentMethod::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'requires_reference']),
            'canCollectPayment' => $request->user()->can('sales-invoices.collect'),
        ]);
    }

    public function collectPayment(Request $request, SalesInvoice $salesInvoice, DocumentNumberService $numbers, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()->can('sales-invoices.collect'), 403);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_date' => ['required', 'date'],
            'payment_method_id' => ['required', 'integer', Rule::exists('payment_methods', 'id')->where('is_active', true)],
            'transaction_reference' => [
                'nullable', 'string', 'max:120',
                Rule::requiredIf(fn () => PaymentMethod::query()->whereKey($request->input('payment_method_id'))
                    ->where('is_active', true)->value('requires_reference')),
            ],
        ]);

        DB::transaction(function () use ($request, $salesInvoice, $data, $numbers, $audit) {
            $invoice = SalesInvoice::query()->lockForUpdate()->findOrFail($salesInvoice->id);
            abort_unless(in_array($invoice->status, ['issued', 'partially_paid'], true), 422,
                'Invoice is not accepting payment.');
            $amount = DecimalAmount::toMinor($data['amount']);
            $due = DecimalAmount::toMinor($invoice->balance_due);
            abort_if($amount > $due, 422, 'Payment cannot exceed the outstanding balance.');

            $invoice->receipts()->create([
                'receipt_number' => $numbers->next('sales_invoice_receipt', 'IR-'),
                'payment_date' => $data['payment_date'],
                'amount' => DecimalAmount::fromMinor($amount),
                'payment_method_id' => $data['payment_method_id'],
                'transaction_reference' => $data['transaction_reference'] ?? null,
                'status' => 'recorded',
                'recorded_by' => $request->user()->id,
            ]);

            $newReceived = DecimalAmount::toMinor($invoice->amount_received) + $amount;
            $newDue = $due - $amount;
            $invoice->update([
                'amount_received' => DecimalAmount::fromMinor($newReceived),
                'balance_due' => DecimalAmount::fromMinor($newDue),
                'status' => $newDue === 0 ? 'paid' : 'partially_paid',
            ]);

            $audit->record('sales_invoice.payment_collected', $invoice,
                ['balance_due' => DecimalAmount::fromMinor($due)],
                ['balance_due' => DecimalAmount::fromMinor($newDue), 'amount_received' => DecimalAmount::fromMinor($newReceived)]);
        });

        return back()->with('success', 'Payment recorded against invoice.');
    }
}
