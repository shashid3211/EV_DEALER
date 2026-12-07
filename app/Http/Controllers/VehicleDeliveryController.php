<?php

namespace App\Http\Controllers;

use App\Models\SalesInvoice;
use App\Models\SalesOrder;
use App\Models\Vehicle;
use App\Models\VehicleDelivery;
use App\Models\VehicleWarranty;
use App\Enums\VehicleStatus;
use App\Services\AuditLogger;
use App\Services\DocumentNumberService;
use App\Services\WarrantyPolicyResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class VehicleDeliveryController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('delivery.view'), 403);
        $deliveries = VehicleDelivery::with(['customer', 'vehicle', 'invoice'])
            ->latest()->paginate(25)->withQueryString();

        return Inertia::render('Delivery/Index', ['deliveries' => $deliveries]);
    }

    public function schedule(Request $request, SalesOrder $salesOrder, DocumentNumberService $numbers): RedirectResponse
    {
        abort_unless($request->user()->can('delivery.manage'), 403);
        $data = $request->validate(['scheduled_at' => ['required', 'date', 'after:now']]);

        $delivery = DB::transaction(function () use ($request, $salesOrder, $data, $numbers) {
            $order = SalesOrder::query()->lockForUpdate()->findOrFail($salesOrder->id);
            abort_unless($order->status === 'invoiced', 422, 'An issued invoice is required before scheduling delivery.');
            $invoice = SalesInvoice::where('sales_order_id', $order->id)->firstOrFail();
            abort_if(VehicleDelivery::where('sales_order_id', $order->id)
                ->whereIn('handover_status', ['scheduled', 'delivered'])->exists(), 422,
                'A delivery record already exists for this sales order.');

            return VehicleDelivery::create([
                'delivery_number' => $numbers->next('vehicle_delivery', 'DLV-'),
                'sales_order_id' => $order->id,
                'booking_id' => $order->booking_id,
                'sales_invoice_id' => $invoice->id,
                'vehicle_id' => $order->vehicle_id,
                'customer_id' => $order->customer_id,
                'scheduled_at' => $data['scheduled_at'],
                'handover_status' => 'scheduled',
                'created_by' => $request->user()->id,
            ]);
        });

        return back()->with('success', "Delivery {$delivery->delivery_number} scheduled.");
    }

    public function complete(Request $request, VehicleDelivery $delivery, AuditLogger $audit, WarrantyPolicyResolver $policyResolver): RedirectResponse
    {
        abort_unless($request->user()->can('delivery.complete'), 403);
        $data = $request->validate([
            'customer_name_acknowledged' => ['accepted'],
            'odometer_km' => ['required', 'numeric', 'min:0'],
            'charger_accessories_handed_over' => ['accepted'],
            'documents_handed_over' => ['accepted'],
            'handover_notes' => ['nullable', 'string', 'max:3000'],
        ]);

        DB::transaction(function () use ($request, $delivery, $data, $audit, $policyResolver) {
            $locked = VehicleDelivery::query()->lockForUpdate()->findOrFail($delivery->id);
            abort_unless($locked->handover_status === 'scheduled', 422, 'Delivery is not scheduled.');
            $invoice = SalesInvoice::query()->lockForUpdate()->findOrFail($locked->sales_invoice_id);
            abort_unless($invoice->status === 'paid', 422,
                'Outstanding invoice balance must be cleared before delivery.');

            $vehicle = Vehicle::query()->lockForUpdate()->findOrFail($locked->vehicle_id);
            abort_unless(in_array($vehicle->status, [VehicleStatus::RESERVED, VehicleStatus::ALLOCATED], true),
                422, 'Vehicle is not allocated for delivery.');

            $locked->update([
                ...$data,
                'handover_status' => 'delivered',
                'delivered_at' => now(),
                'delivered_by' => $request->user()->id,
            ]);
            $vehicle->update([
                'status' => VehicleStatus::DELIVERED,
                'current_customer_id' => $locked->customer_id,
            ]);
            SalesOrder::whereKey($locked->sales_order_id)->update(['status' => 'delivered']);
            \App\Models\Booking::whereKey($locked->booking_id)->update(['status' => 'delivered']);

            // Resolve policy against the actual delivered variant and delivery date.
            // A missing matching policy fails the delivery transaction instead of silently
            // activating an unrelated global/first policy or delivering without coverage.
            $deliveryDate = $locked->delivered_at ?? now();
            $policy = $policyResolver->resolve($vehicle, $deliveryDate);
            $start = $deliveryDate->toDateString();
            VehicleWarranty::firstOrCreate(
                ['vehicle_id' => $vehicle->id],
                [
                    'customer_id' => $locked->customer_id,
                    'sales_invoice_id' => $invoice->id,
                    'vehicle_delivery_id' => $locked->id,
                    'warranty_policy_id' => $policy->id,
                    'warranty_number' => app(DocumentNumberService::class)->next('warranty', 'WAR-'),
                    'activated_at' => $deliveryDate,
                    'vehicle_coverage_start' => $start,
                    'vehicle_coverage_end' => $deliveryDate->copy()->addMonths((int) $policy->vehicle_months)->toDateString(),
                    'battery_coverage_start' => $start,
                    'battery_coverage_end' => $deliveryDate->copy()->addMonths((int) $policy->battery_months)->toDateString(),
                    'motor_coverage_start' => $start,
                    'motor_coverage_end' => $deliveryDate->copy()->addMonths((int) $policy->motor_months)->toDateString(),
                    'status' => 'active',
                    'activation_source' => 'delivery',
                ],
            );

            $audit->record('vehicle.delivered', $locked, ['handover_status' => 'scheduled'],
                ['handover_status' => 'delivered', 'vehicle_id' => $vehicle->id]);
        });

        return back()->with('success', 'Vehicle delivery completed.');
    }
}
