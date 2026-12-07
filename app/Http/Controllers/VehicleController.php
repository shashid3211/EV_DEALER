<?php

namespace App\Http\Controllers;

use App\Enums\VehicleStatus;
use App\Http\Requests\StoreVehicleRequest;
use App\Models\Vehicle;
use App\Models\VehicleMovement;
use App\Services\AuditLogger;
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
            'filters' => $request->only('search', 'status'),
            'statuses' => collect(VehicleStatus::cases())->map(fn ($s) => [
                'value' => $s->value, 'label' => str($s->value)->replace('_', ' ')->title()->toString(),
            ]),
        ]);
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
