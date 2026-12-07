<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBrandRequest;
use App\Http\Requests\StoreVehicleModelRequest;
use App\Http\Requests\StoreVehicleVariantRequest;
use App\Http\Requests\UpdateBrandRequest;
use App\Http\Requests\UpdateVehicleModelRequest;
use App\Http\Requests\UpdateVehicleVariantRequest;
use App\Models\Brand;
use App\Models\VehicleModel;
use App\Models\VehicleVariant;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CatalogueController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('catalogue.view'), 403);

        return Inertia::render('Catalogue/Index', [
            'brands' => Brand::query()->with(['models.variants'])->orderBy('name')->get(),
            'canManage' => $request->user()->can('catalogue.manage'),
            'filters' => $request->only('search'),
        ]);
    }

    public function storeBrand(StoreBrandRequest $request, AuditLogger $audit): RedirectResponse
    {
        $brand = Brand::create($request->validated() + ['is_active' => true]);
        $audit->record('catalogue.brand.created', $brand, [], $brand->toArray());

        return back()->with('success', 'Brand created.');
    }

    public function storeModel(StoreVehicleModelRequest $request, AuditLogger $audit): RedirectResponse
    {
        $model = VehicleModel::create($request->validated() + ['is_active' => true]);
        $audit->record('catalogue.model.created', $model, [], $model->toArray());

        return back()->with('success', 'Vehicle model created.');
    }

    public function storeVariant(StoreVehicleVariantRequest $request, AuditLogger $audit): RedirectResponse
    {
        $variant = VehicleVariant::create($request->validated() + ['is_active' => true]);
        $audit->record('catalogue.variant.created', $variant, [], $variant->toArray());

        return back()->with('success', 'Vehicle variant created.');
    }

    public function updateBrand(UpdateBrandRequest $request, Brand $brand, AuditLogger $audit): RedirectResponse
    {
        $old = $brand->only(['name', 'code', 'description', 'is_active']);
        $brand->update($request->validated());
        $audit->record('catalogue.brand.updated', $brand, $old, $brand->only(array_keys($old)));

        return back()->with('success', 'Brand updated.');
    }

    public function updateModel(UpdateVehicleModelRequest $request, VehicleModel $model, AuditLogger $audit): RedirectResponse
    {
        $old = $model->only(['brand_id', 'name', 'code', 'vehicle_type', 'description', 'is_active']);
        $model->update($request->validated());
        $audit->record('catalogue.model.updated', $model, $old, $model->only(array_keys($old)));

        return back()->with('success', 'Vehicle model updated.');
    }

    public function updateVariant(UpdateVehicleVariantRequest $request, VehicleVariant $variant, AuditLogger $audit): RedirectResponse
    {
        $old = $variant->only([
            'vehicle_model_id', 'name', 'code', 'battery_capacity_kwh',
            'claimed_range_km', 'motor_power_kw', 'ex_showroom_price',
            'specifications', 'is_active',
        ]);
        $variant->update($request->validated());
        $audit->record('catalogue.variant.updated', $variant, $old, $variant->only(array_keys($old)));

        return back()->with('success', 'Vehicle variant updated.');
    }

    public function deactivateModel(VehicleModel $model, AuditLogger $audit): RedirectResponse
    {
        abort_unless(request()->user()->can('catalogue.manage'), 403);
        abort_if($model->variants()->where('is_active', true)->exists(), 422,
            'Deactivate active variants before deactivating this model.');

        $old = $model->only(['is_active']);
        $model->update(['is_active' => false]);
        $audit->record('catalogue.model.deactivated', $model, $old, $model->only(['is_active']));

        return back()->with('success', 'Vehicle model deactivated.');
    }

    public function deactivateBrand(Brand $brand, AuditLogger $audit): RedirectResponse
    {
        abort_unless(request()->user()->can('catalogue.manage'), 403);
        abort_if($brand->models()->where('is_active', true)->exists(), 422,
            'Deactivate active models before deactivating this brand.');

        $old = $brand->only(['is_active']);
        $brand->update(['is_active' => false]);
        $audit->record('catalogue.brand.deactivated', $brand, $old, $brand->only(['is_active']));

        return back()->with('success', 'Brand deactivated.');
    }

    public function deactivateVariant(VehicleVariant $variant, AuditLogger $audit): RedirectResponse
    {
        abort_unless(request()->user()->can('catalogue.manage'), 403);
        abort_if($variant->vehicles()->exists(), 422,
            'This variant has vehicle records. It can only be deactivated.');

        $old = $variant->only(['is_active']);
        $variant->update(['is_active' => false]);
        $audit->record('catalogue.variant.deactivated', $variant, $old, $variant->only(['is_active']));

        return back()->with('success', 'Variant deactivated.');
    }
}
