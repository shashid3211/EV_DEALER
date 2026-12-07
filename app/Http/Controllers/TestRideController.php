<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTestRideRequest;
use App\Models\TestRide;
use App\Models\Vehicle;
use App\Models\Customer;
use App\Models\Lead;
use App\Services\AuditLogger;
use App\Services\DocumentNumberService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class TestRideController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('test-rides.view'), 403);

        $rides = TestRide::query()
            ->with(['customer', 'vehicle.variant.vehicleModel.brand', 'assignedUser'])
            ->when($request->filled('from'), fn ($q) => $q->whereDate('scheduled_at', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('scheduled_at', '<=', $request->date('to')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->orderBy('scheduled_at')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('CRM/TestRides/Index', [
            'testRides' => $rides,
            'filters' => $request->only('from', 'to', 'status'),
            'customers' => Customer::query()->where('is_active', true)->orderBy('first_name')->get(['id', 'first_name', 'last_name', 'business_name', 'phone']),
            'leads' => Lead::query()->latest()->limit(200)->get(['id', 'lead_number', 'customer_id']),
            'vehicles' => Vehicle::query()->where('status', VehicleStatus::IN_STOCK)->with('variant.vehicleModel.brand')->get(['id', 'vin', 'chassis_number', 'vehicle_variant_id']),
        ]);
    }

    public function store(
        StoreTestRideRequest $request,
        DocumentNumberService $numbers,
        AuditLogger $audit,
    ): RedirectResponse {
        $ride = DB::transaction(function () use ($request, $numbers, $audit) {
            $vehicle = Vehicle::query()->lockForUpdate()->findOrFail($request->integer('vehicle_id'));

            abort_unless($vehicle->status->value === 'in_stock', 422,
                'Only an in-stock vehicle can be scheduled for a test ride.');

            $ride = TestRide::create($request->validated() + [
                'test_ride_number' => $numbers->next('test_ride', 'TR-'),
                'status' => 'scheduled',
                'created_by' => $request->user()->id,
            ]);

            $audit->record('test_ride.scheduled', $ride, [], $ride->toArray());

            return $ride;
        });

        return back()->with('success', "Test ride {$ride->test_ride_number} scheduled.");
    }

    public function recordOutcome(Request $request, TestRide $testRide, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()->can('test-rides.manage'), 403);

        $data = $request->validate([
            'status' => ['required', 'in:completed,cancelled,no_show'],
            'odometer_start_km' => ['nullable', 'numeric', 'min:0'],
            'odometer_end_km' => ['nullable', 'numeric', 'gte:odometer_start_km'],
            'customer_feedback' => ['nullable', 'string', 'max:3000'],
            'staff_notes' => ['nullable', 'string', 'max:3000'],
        ]);

        abort_if($testRide->status !== 'scheduled', 422, 'Only scheduled test rides can be closed.');

        $old = $testRide->only(['status']);
        $testRide->update($data + ['completed_at' => now()]);
        $audit->record('test_ride.outcome_recorded', $testRide, $old, $testRide->only([
            'status', 'odometer_start_km', 'odometer_end_km', 'customer_feedback',
        ]));

        return back()->with('success', 'Test ride outcome saved.');
    }
}
