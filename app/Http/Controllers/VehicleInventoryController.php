<?php

namespace App\Http\Controllers;

use App\Enums\VehicleStatus;
use App\Models\Vehicle;
use App\Models\VehicleInventoryAdjustment;
use App\Models\VehicleMovement;
use App\Models\StockLocation;
use App\Models\Brand;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Validation\Rule;

class VehicleInventoryController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('inventory.view'), 403);

        $filters = $request->validate([
            'location_id' => ['nullable', 'integer', 'exists:stock_locations,id'],
            'status' => ['nullable', Rule::in(array_map(fn ($case) => $case->value, VehicleStatus::cases()))],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'search' => ['nullable', 'string', 'max:120'],
        ]);

        $vehicles = Vehicle::query()
            ->with(['variant.vehicleModel.brand', 'colour', 'stockLocation'])
            ->when($filters['location_id'] ?? null, fn ($q, $id) => $q->where('stock_location_id', $id))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['brand_id'] ?? null, fn ($q, $id) => $q->whereHas('variant.vehicleModel', fn ($m) => $m->where('brand_id', $id)))
            ->when(trim($filters['search'] ?? '') !== '', function ($query) use ($filters) {
                $term = trim($filters['search']);
                $query->where(function ($q) use ($term) {
                    $q->where('chassis_number', 'like', '%'.$term.'%')
                        ->orWhere('vin', 'like', '%'.$term.'%')
                        ->orWhere('motor_serial_number', 'like', '%'.$term.'%')
                        ->orWhereHas('variant.vehicleModel.brand', fn ($brand) => $brand->where('name', 'like', '%'.$term.'%'))
                        ->orWhereHas('variant.vehicleModel', fn ($model) => $model->where('name', 'like', '%'.$term.'%'))
                        ->orWhereHas('variant', fn ($variant) => $variant->where('name', 'like', '%'.$term.'%'));
                });
            })
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(30)->withQueryString();

        $inventorySummary = Vehicle::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')->pluck('total', 'status');

        return Inertia::render('Inventory/Vehicles/Index', [
            'vehicles' => $vehicles,
            'locations' => StockLocation::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'brands' => Brand::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'inventorySummary' => $inventorySummary,
            'filters' => ['location_id' => $filters['location_id'] ?? '', 'status' => $filters['status'] ?? '', 'brand_id' => $filters['brand_id'] ?? '', 'search' => $filters['search'] ?? ''],
        ]);
    }

    public function transfer(Request $request, Vehicle $vehicle, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()->can('vehicles.move'), 403);
        $data = $request->validate([
            'to_location_id' => ['required', 'integer', 'exists:stock_locations,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $vehicle, $data, $audit) {
            $locked = Vehicle::query()->lockForUpdate()->findOrFail($vehicle->id);
            abort_unless(in_array($locked->status, [
                VehicleStatus::IN_STOCK, VehicleStatus::QUARANTINED,
            ], true), 422, 'Only stock or quarantined vehicles can be transferred.');

            abort_if((int) $locked->stock_location_id === (int) $data['to_location_id'],
                422, 'Vehicle is already at the selected location.');

            $from = $locked->stock_location_id;
            $locked->update(['stock_location_id' => $data['to_location_id']]);

            VehicleMovement::create([
                'vehicle_id' => $locked->id,
                'from_location_id' => $from,
                'to_location_id' => $data['to_location_id'],
                'movement_type' => 'location_transfer',
                'moved_at' => now(),
                'moved_by' => $request->user()->id,
                'notes' => $data['notes'] ?? null,
            ]);

            $audit->record('vehicle.location_transferred', $locked, [
                'stock_location_id' => $from,
            ], ['stock_location_id' => $data['to_location_id']]);
        });

        return back()->with('success', 'Vehicle transferred.');
    }

    public function adjustStatus(Request $request, Vehicle $vehicle, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()->can('inventory.adjust'), 403);
        $data = $request->validate([
            'status' => ['required', Rule::in([
                VehicleStatus::QUARANTINED->value,
                VehicleStatus::IN_STOCK->value,
                VehicleStatus::RETURNED_TO_SUPPLIER->value,
            ])],
            'reason' => ['required', 'string', 'min:8', 'max:1000'],
            'reference_number' => ['nullable', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($request, $vehicle, $data, $audit) {
            $locked = Vehicle::query()->lockForUpdate()->findOrFail($vehicle->id);
            abort_unless(in_array($locked->status, [
                VehicleStatus::IN_STOCK, VehicleStatus::QUARANTINED,
            ], true), 422, 'This vehicle status cannot be adjusted through inventory.');

            $oldStatus = $locked->status->value;
            $locked->update(['status' => VehicleStatus::from($data['status'])]);

            VehicleInventoryAdjustment::create([
                'vehicle_id' => $locked->id,
                'from_status' => $oldStatus,
                'to_status' => $data['status'],
                'reason' => $data['reason'],
                'reference_number' => $data['reference_number'] ?? null,
                'adjusted_by' => $request->user()->id,
                'adjusted_at' => now(),
            ]);

            $audit->record('vehicle.inventory_status_adjusted', $locked,
                ['status' => $oldStatus], ['status' => $data['status'], 'reason' => $data['reason']]);
        });

        return back()->with('success', 'Inventory status adjusted with audit history.');
    }
}
