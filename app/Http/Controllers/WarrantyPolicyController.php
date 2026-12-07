<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\VehicleModel;
use App\Models\VehicleVariant;
use App\Models\WarrantyPolicy;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class WarrantyPolicyController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('warranty.policies.view'), 403);
        return Inertia::render('Warranty/Policies/Index', [
            'policies' => WarrantyPolicy::with(['brand', 'vehicleModel', 'variant'])
                ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%'.$request->string('search').'%'))
                ->latest()->paginate(25)->withQueryString(),
            'brands' => Brand::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'models' => VehicleModel::where('is_active', true)->orderBy('name')->get(['id', 'brand_id', 'name']),
            'variants' => VehicleVariant::where('is_active', true)->orderBy('name')->get(['id', 'vehicle_model_id', 'name']),
            'filters' => $request->only('search'),
        ]);
    }

    public function store(Request $request, AuditLogger $audit)
    {
        abort_unless($request->user()->can('warranty.policies.manage'), 403);
        $data = $this->validated($request);
        $policy = WarrantyPolicy::create($data);
        $audit->record('warranty_policy.created', $policy, [], $policy->toArray());
        return back()->with('success', 'Warranty policy created.');
    }

    public function update(Request $request, WarrantyPolicy $policy, AuditLogger $audit)
    {
        abort_unless($request->user()->can('warranty.policies.manage'), 403);
        $data = $this->validated($request);
        $before = $policy->toArray();
        $policy->update($data);
        $audit->record('warranty_policy.updated', $policy, $before, $policy->fresh()->toArray());
        return back()->with('success', 'Warranty policy updated.');
    }

    public function toggle(Request $request, WarrantyPolicy $policy, AuditLogger $audit)
    {
        abort_unless($request->user()->can('warranty.policies.manage'), 403);
        $before = $policy->toArray();
        $policy->update(['is_active' => ! $policy->is_active]);
        $audit->record('warranty_policy.toggled', $policy, $before, $policy->fresh()->toArray());
        return back()->with('success', 'Warranty policy status updated.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'brand_id' => ['nullable', 'exists:brands,id'],
            'vehicle_model_id' => ['nullable', 'exists:vehicle_models,id'],
            'variant_id' => ['nullable', 'exists:vehicle_variants,id'],
            'is_active' => ['required', 'boolean'],
            'vehicle_months' => ['required', 'integer', 'min:0', 'max:120'],
            'battery_months' => ['required', 'integer', 'min:0', 'max:180'],
            'motor_months' => ['required', 'integer', 'min:0', 'max:180'],
            'vehicle_km_limit' => ['nullable', 'integer', 'min:0'],
            'battery_km_limit' => ['nullable', 'integer', 'min:0'],
            'motor_km_limit' => ['nullable', 'integer', 'min:0'],
            'effective_from' => ['nullable', 'date'],
            'effective_until' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'terms' => ['nullable', 'array'],
            'exclusions' => ['nullable', 'array'],
        ]);
        if (! empty($data['vehicle_model_id']) && ! empty($data['brand_id'])
            && ! VehicleModel::whereKey($data['vehicle_model_id'])->where('brand_id', $data['brand_id'])->exists()) {
            throw ValidationException::withMessages(['vehicle_model_id' => 'Selected model does not belong to the selected brand.']);
        }
        if (! empty($data['variant_id']) && ! VehicleVariant::whereKey($data['variant_id'])
            ->where('vehicle_model_id', $data['vehicle_model_id'] ?? null)->exists()) {
            throw ValidationException::withMessages(['variant_id' => 'Selected variant must belong to the selected model.']);
        }
        return $data;
    }
}
