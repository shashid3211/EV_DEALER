<?php

namespace App\Http\Controllers;

use App\Http\Requests\SavePdiResultsRequest;
use App\Http\Requests\StorePdiRequest;
use App\Models\PdiTemplate;
use App\Models\SalesOrder;
use App\Models\Vehicle;
use App\Models\VehiclePdi;
use App\Models\VehiclePdiResult;
use App\Services\AuditLogger;
use App\Services\DocumentNumberService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class VehiclePdiController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('delivery.pdi.view'), 403);
        $records = VehiclePdi::with(['vehicle.variant.vehicleModel.brand', 'salesOrder.customer', 'template'])
            ->latest()->paginate(25)->withQueryString();

        $eligibleOrders = SalesOrder::query()
            ->with(['customer', 'vehicle.variant.vehicleModel.brand'])
            ->whereIn('status', ['pending_delivery', 'pdi_in_progress'])
            ->whereDoesntHave('vehiclePdis', fn ($query) => $query->whereIn('status', ['in_progress', 'passed']))
            ->latest()->limit(100)->get();

        return Inertia::render('Delivery/Pdi/Index', [
            'records' => $records,
            'eligibleOrders' => $eligibleOrders,
            'templates' => PdiTemplate::query()->where('is_active', true)
                ->with(['items', 'brand:id,name', 'vehicleModel:id,brand_id,name'])
                ->orderBy('name')->get(),
            'canManage' => $request->user()->can('delivery.pdi.manage'),
        ]);
    }

    public function store(
        StorePdiRequest $request,
        DocumentNumberService $numbers,
        AuditLogger $audit,
    ): RedirectResponse {
        $pdi = DB::transaction(function () use ($request, $numbers, $audit) {
            $order = SalesOrder::query()->lockForUpdate()->findOrFail($request->integer('sales_order_id'));
            abort_unless(in_array($order->status, ['pending_delivery', 'pdi_in_progress'], true),
                422, 'Sales order is not eligible for PDI.');
            abort_if(VehiclePdi::where('sales_order_id', $order->id)
                ->whereIn('status', ['in_progress', 'passed'])->exists(), 422,
                'An active or passed PDI already exists for this sales order.');

            $vehicle = Vehicle::query()->lockForUpdate()->findOrFail($order->vehicle_id);
            $vehicle->loadMissing('variant.vehicleModel');
            $vehicleModelId = $vehicle->variant?->vehicle_model_id;
            $brandId = $vehicle->variant?->vehicleModel?->brand_id;
            abort_unless($vehicleModelId && $brandId, 422,
                'The selected vehicle must have a valid brand, model and variant before PDI can start.');

            $template = PdiTemplate::query()->lockForUpdate()
                ->where('is_active', true)
                ->findOrFail($request->integer('pdi_template_id'));
            $brandMatches = $template->brand_id === null || (int) $template->brand_id === (int) $brandId;
            $modelMatches = $template->vehicle_model_id === null || (int) $template->vehicle_model_id === (int) $vehicleModelId;
            abort_unless($brandMatches && $modelMatches, 422,
                'The selected PDI template is not applicable to this vehicle brand and model.');

            $pdi = VehiclePdi::create([
                'pdi_number' => $numbers->next('pdi', 'PDI-'),
                'sales_order_id' => $order->id,
                'booking_id' => $order->booking_id,
                'vehicle_id' => $vehicle->id,
                'pdi_template_id' => $template->id,
                'status' => 'in_progress',
                'started_at' => now(),
                'inspected_by' => $request->user()->id,
                'overall_notes' => $request->validated('overall_notes'),
            ]);

            foreach ($template->items as $item) {
                VehiclePdiResult::create([
                    'vehicle_pdi_id' => $pdi->id,
                    'pdi_template_item_id' => $item->id,
                    'result' => 'pending',
                ]);
            }

            $order->update(['status' => 'pdi_in_progress']);
            $audit->record('vehicle_pdi.started', $pdi, [], $pdi->toArray());

            return $pdi;
        });

        return to_route('pdi.show', $pdi)->with('success', 'PDI started.');
    }

    public function show(Request $request, VehiclePdi $pdi): Response
    {
        abort_unless($request->user()->can('delivery.pdi.view'), 403);
        $pdi->load(['template.items', 'results.templateItem', 'vehicle.variant.vehicleModel.brand', 'salesOrder.customer']);

        return Inertia::render('Delivery/Pdi/Show', [
            'pdi' => $pdi,
            'canManage' => $request->user()->can('delivery.pdi.manage'),
            'canApprove' => $request->user()->can('delivery.pdi.approve'),
        ]);
    }

    public function saveResults(
        SavePdiResultsRequest $request,
        VehiclePdi $pdi,
        AuditLogger $audit,
    ): RedirectResponse {
        abort_unless($pdi->status === 'in_progress', 422, 'Only an in-progress PDI can be edited.');

        DB::transaction(function () use ($request, $pdi, $audit) {
            foreach ($request->validated('results') as $result) {
                $row = VehiclePdiResult::query()
                    ->where('vehicle_pdi_id', $pdi->id)
                    ->where('pdi_template_item_id', $result['pdi_template_item_id'])
                    ->firstOrFail();

                $row->update([
                    ...$result,
                    'checked_by' => $request->user()->id,
                    'checked_at' => now(),
                ]);
            }

            $audit->record('vehicle_pdi.results_saved', $pdi, [], [
                'updated_result_count' => count($request->validated('results')),
            ]);
        });

        return back()->with('success', 'PDI results saved.');
    }

    public function submitForApproval(Request $request, VehiclePdi $pdi, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()->can('delivery.pdi.approve'), 403);

        DB::transaction(function () use ($request, $pdi, $audit) {
            $locked = VehiclePdi::query()->lockForUpdate()->findOrFail($pdi->id);
            abort_unless($locked->status === 'in_progress', 422);
            $pending = $locked->results()->where('result', 'pending')
                ->whereHas('templateItem', fn ($query) => $query->where('is_mandatory', true))
                ->exists();
            $failed = $locked->results()->where('result', 'fail')->exists();
            abort_if($pending, 422, 'Complete every mandatory PDI checklist item before submission.');
            abort_if($failed, 422, 'Resolve failed checklist items before submission.');

            $locked->update(['status' => 'passed', 'completed_at' => now()]);
            $audit->record('vehicle_pdi.passed', $locked, ['status' => 'in_progress'], ['status' => 'passed']);
        });

        return back()->with('success', 'PDI passed. Delivery approval can proceed.');
    }

    public function failAndReopen(Request $request, VehiclePdi $pdi, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()->can('delivery.pdi.approve'), 403);
        abort_unless($pdi->status === 'passed', 422, 'Only a passed PDI can be reopened.');

        $data = $request->validate(['reason' => ['required', 'string', 'min:8', 'max:1000']]);
        $pdi->update(['status' => 'in_progress', 'completed_at' => null, 'overall_notes' => trim(($pdi->overall_notes ?? '')."
Reopened: ".$data['reason'])]);
        $audit->record('vehicle_pdi.reopened', $pdi, ['status' => 'passed'], ['status' => 'in_progress', 'reason' => $data['reason']]);

        return back()->with('success', 'PDI reopened for correction.');
    }
}
