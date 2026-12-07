<?php
namespace App\Http\Controllers;

use App\Models\Vehicle;
use App\Models\VehicleComponent;
use App\Models\VehicleComponentInstallation;
use App\Models\Brand;
use App\Models\Manufacturer;
use App\Models\VehicleVariant;
use App\Services\AuditLogger;
use App\Services\ComponentLifecycleService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VehicleComponentController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('components.view'), 403);
        return Inertia::render('Components/Index', [
            'components' => VehicleComponent::query()
                ->when($request->filled('component_type'), fn ($q) => $q->where('component_type', $request->string('component_type')))
                ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
                ->latest()->paginate(25)->withQueryString(),
            'manufacturers' => Manufacturer::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'brands' => Brand::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'vehicles' => Vehicle::with('variant.vehicleModel.brand')->latest()->limit(300)->get(),
            'installations' => VehicleComponentInstallation::with(['vehicle.variant.vehicleModel.brand', 'component'])
                ->where('is_current', true)->latest('installed_at')->limit(300)->get(),
            'filters' => $request->only('component_type', 'status'),
        ]);
    }

    public function store(Request $request, AuditLogger $audit)
    {
        abort_unless($request->user()->can('components.manage'), 403);
        $data = $request->validate([
            'component_type' => ['required', 'in:battery,motor,controller,charger,display,other'],
            'manufacturer_id' => ['nullable', 'exists:manufacturers,id'],
            'brand_id' => ['nullable', 'exists:brands,id'],
            'model_number' => ['nullable', 'string', 'max:100'],
            'serial_number' => ['required', 'string', 'max:120', 'unique:vehicle_components,serial_number'],
            'part_number' => ['nullable', 'string', 'max:100'],
            'rated_capacity_kwh' => ['nullable', 'numeric', 'gt:0'],
            'voltage' => ['nullable', 'numeric', 'gt:0'],
            'chemistry' => ['nullable', 'string', 'max:80'],
            'manufactured_at' => ['nullable', 'date'],
            'received_at' => ['nullable', 'date'],
            'metadata' => ['nullable', 'array'],
        ]);
        $component = VehicleComponent::create([...$data, 'status' => 'available']);
        $audit->record('vehicle_component.created', $component, [], $component->toArray());
        return back()->with('success', 'Serialized component registered.');
    }

    public function install(Request $request, Vehicle $vehicle, ComponentLifecycleService $lifecycle, AuditLogger $audit)
    {
        abort_unless($request->user()->can('components.install'), 403);
        $data = $request->validate([
            'vehicle_component_id' => ['required', 'exists:vehicle_components,id'],
            'component_role' => ['required', 'in:battery,motor,controller,charger,display,other'],
            'odometer_km' => ['required', 'numeric', 'min:0'],
            'service_job_card_id' => ['nullable', 'exists:service_job_cards,id'],
        ]);
        if (! empty($data['service_job_card_id'])) {
            $jobCard = \App\Models\ServiceJobCard::findOrFail($data['service_job_card_id']);
            abort_unless((int) $jobCard->vehicle_id === (int) $vehicle->id, 422,
                'The selected service job card belongs to a different vehicle.');
        }
        $installation = $lifecycle->install(
            $vehicle->id, (int) $data['vehicle_component_id'], $data['component_role'],
            (float) $data['odometer_km'], $request->user()->id,
            $data['service_job_card_id'] ?? null,
        );
        $audit->record('vehicle_component.installed', $installation, [], $installation->toArray());
        return back()->with('success', 'Component installation recorded.');
    }

    public function remove(Request $request, VehicleComponentInstallation $installation, ComponentLifecycleService $lifecycle, AuditLogger $audit)
    {
        abort_unless($request->user()->can('components.remove'), 403);
        $data = $request->validate([
            'odometer_km' => ['required', 'numeric', 'min:0'],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);
        $before = $installation->toArray();
        $removed = $lifecycle->remove($installation->id, (float) $data['odometer_km'], $data['reason'], $request->user()->id);
        $audit->record('vehicle_component.removed', $removed, $before, $removed->toArray());
        return back()->with('success', 'Component removal recorded.');
    }

    public function vehicleHistory(Request $request, Vehicle $vehicle): Response
    {
        abort_unless($request->user()->can('components.view'), 403);
        $history = VehicleComponentInstallation::with('component')
            ->where('vehicle_id', $vehicle->id)->orderByDesc('installed_at')->get();
        return Inertia::render('Components/VehicleHistory', ['vehicle' => $vehicle, 'history' => $history]);
    }
}
