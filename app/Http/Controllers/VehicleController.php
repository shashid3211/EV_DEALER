<?php

namespace App\Http\Controllers;

use App\Enums\VehicleStatus;
use App\Http\Requests\StoreVehicleRequest;
use App\Http\Requests\UpdateVehicleRequest;
use App\Models\Vehicle;
use App\Models\VehicleMovement;
use App\Models\Colour;
use App\Models\StockLocation;
use App\Models\VehicleVariant;
use App\Services\AuditLogger;
use App\Services\VehicleStockTransferService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class VehicleController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('vehicles.view'), 403);

        $vehicles = Vehicle::query()
            ->with(['variant.vehicleModel.brand', 'colour', 'stockLocation'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $term = '%'.$request->string('search')->trim().'%';
                $query->where(fn ($q) => $q
                    ->where('chassis_number', 'like', $term)
                    ->orWhere('vin', 'like', $term)
                    ->orWhere('motor_serial_number', 'like', $term));
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('Vehicles/Index', [
            'vehicles' => $vehicles,
            'variants' => VehicleVariant::query()->with('vehicleModel.brand')->where('is_active', true)->orderBy('name')->get(['id', 'vehicle_model_id', 'name', 'code']),
            'colours' => Colour::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'stockLocations' => StockLocation::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'canCreate' => $request->user()->can('vehicles.create'),
            'filters' => $request->only('search', 'status'),
            'statuses' => collect(VehicleStatus::cases())->map(fn ($s) => [
                'value' => $s->value, 'label' => str($s->value)->replace('_', ' ')->title()->toString(),
            ]),
        ]);
    }

    public function show(Request $request, Vehicle $vehicle): Response
    {
        abort_unless($request->user()->can('vehicles.view'), 403);

        $vehicle->load([
            'variant.vehicleModel.brand', 'colour', 'stockLocation', 'customer',
            'movements.fromLocation', 'movements.toLocation', 'movements.movedBy',
        ]);

        return Inertia::render('Vehicles/Show', [
            'vehicle' => $vehicle,
            'transferLocations' => StockLocation::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'canTransfer' => $request->user()->can('vehicles.move'),
            'canUpdate' => $request->user()->can('vehicles.update'),
            'colours' => Colour::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function transfer(Request $request, Vehicle $vehicle, VehicleStockTransferService $transfers, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()->can('vehicles.move'), 403);

        $data = $request->validate([
            'destination_location_id' => ['required', 'integer', 'exists:stock_locations,id'],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        DB::transaction(function () use ($vehicle, $transfers, $audit, $data, $request) {
            $movement = $transfers->transfer(
                $vehicle->id,
                (int) $data['destination_location_id'],
                (int) $request->user()->id,
                $data['reason'],
            );

            $vehicle->refresh();
            $audit->record('vehicle.stock_transferred', $vehicle,
                ['stock_location_id' => $movement->from_location_id],
                ['stock_location_id' => $movement->to_location_id, 'movement_id' => $movement->id, 'reason' => $data['reason']],
            );
        });

        return back()->with('success', 'Vehicle stock location updated and movement recorded.');
    }

    public function update(UpdateVehicleRequest $request, Vehicle $vehicle, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validated();
        DB::transaction(function () use ($vehicle, $data, $audit) {
            $locked = Vehicle::query()->lockForUpdate()->findOrFail($vehicle->id);
            $before = $locked->only(['colour_id', 'motor_serial_number', 'manufacturing_month', 'manufacturing_year', 'purchase_date', 'purchase_cost', 'notes']);
            $locked->update($data);
            $audit->record('vehicle.updated', $locked, $before, $locked->only(array_keys($before)));
        });

        return back()->with('success', 'Vehicle details updated.');
    }

    public function store(StoreVehicleRequest $request, AuditLogger $audit): RedirectResponse
    {
        $vehicle = DB::transaction(function () use ($request, $audit) {
            $data = $request->validated();
            $vehicle = Vehicle::create($data + ['status' => VehicleStatus::IN_STOCK]);

            VehicleMovement::create([
                'vehicle_id' => $vehicle->id,
                'from_location_id' => null,
                'to_location_id' => $vehicle->stock_location_id,
                'movement_type' => 'initial_receipt',
                'moved_at' => now(),
                'moved_by' => $request->user()->id,
                'notes' => 'Initial vehicle stock registration',
            ]);

            $audit->record('vehicle.registered', $vehicle, [], $vehicle->toArray());

            return $vehicle;
        });

        return to_route('vehicles.index')->with('success', "Vehicle {$vehicle->chassis_number} registered.");
    }
}
