<?php

use App\Models\Brand;
use App\Models\User;
use App\Models\VehicleModel;
use App\Models\VehicleVariant;
use Spatie\Permission\Models\Permission;

function catalogueManager(): User
{
    $permission = Permission::findOrCreate('catalogue.manage', 'web');
    $user = User::factory()->create();
    $user->givePermissionTo($permission);

    return $user;
}

it('updates a brand and records the change in the audit log', function () {
    $user = catalogueManager();
    $brand = Brand::create(['name' => 'Old Brand', 'code' => 'OLD']);

    $this->actingAs($user)->put(route('catalogue.brands.update', $brand), [
        'name' => 'New Brand',
        'code' => 'NEW',
        'description' => 'Updated description',
    ])->assertRedirect();

    $this->assertDatabaseHas('brands', [
        'id' => $brand->id,
        'name' => 'New Brand',
        'code' => 'NEW',
    ]);
    $this->assertDatabaseHas('audit_logs', [
        'event' => 'catalogue.brand.updated',
        'auditable_id' => $brand->id,
    ]);
});

it('updates a vehicle model without allowing duplicate codes within its brand', function () {
    $user = catalogueManager();
    $brand = Brand::create(['name' => 'Brand A', 'code' => 'BRANDA']);
    $model = VehicleModel::create([
        'brand_id' => $brand->id, 'name' => 'Model A', 'code' => 'MODELA',
        'vehicle_type' => 'electric_two_wheeler',
    ]);
    VehicleModel::create([
        'brand_id' => $brand->id, 'name' => 'Model B', 'code' => 'MODELB',
        'vehicle_type' => 'electric_two_wheeler',
    ]);

    $this->actingAs($user)->put(route('catalogue.models.update', $model), [
        'brand_id' => $brand->id,
        'name' => 'Model A Updated',
        'code' => 'MODELB',
        'vehicle_type' => 'electric_two_wheeler',
    ])->assertSessionHasErrors('code');

    $this->assertDatabaseHas('vehicle_models', [
        'id' => $model->id,
        'name' => 'Model A',
        'code' => 'MODELA',
    ]);
});

it('updates a variant and protects its model-scoped code uniqueness', function () {
    $user = catalogueManager();
    $brand = Brand::create(['name' => 'Brand B', 'code' => 'BRANDB']);
    $model = VehicleModel::create([
        'brand_id' => $brand->id, 'name' => 'Model', 'code' => 'MODEL',
        'vehicle_type' => 'electric_two_wheeler',
    ]);
    $variant = VehicleVariant::create([
        'vehicle_model_id' => $model->id, 'name' => 'Standard', 'code' => 'STD',
    ]);
    VehicleVariant::create([
        'vehicle_model_id' => $model->id, 'name' => 'Premium', 'code' => 'PREM',
    ]);

    $this->actingAs($user)->put(route('catalogue.variants.update', $variant), [
        'vehicle_model_id' => $model->id,
        'name' => 'Standard Updated',
        'code' => 'STD',
        'claimed_range_km' => 120,
        'ex_showroom_price' => 95000,
    ])->assertRedirect();

    $this->assertDatabaseHas('vehicle_variants', [
        'id' => $variant->id,
        'name' => 'Standard Updated',
        'claimed_range_km' => 120,
    ]);
});

it('prevents deactivating a model while it has active variants', function () {
    $user = catalogueManager();
    $brand = Brand::create(['name' => 'Brand C', 'code' => 'BRANDC']);
    $model = VehicleModel::create([
        'brand_id' => $brand->id, 'name' => 'Model', 'code' => 'MODEL',
        'vehicle_type' => 'electric_two_wheeler',
    ]);
    VehicleVariant::create([
        'vehicle_model_id' => $model->id, 'name' => 'Standard', 'code' => 'STD',
    ]);

    $this->actingAs($user)
        ->patch(route('catalogue.models.deactivate', $model))
        ->assertUnprocessable();

    $this->assertDatabaseHas('vehicle_models', ['id' => $model->id, 'is_active' => true]);
});

it('allows deactivating a variant that is already referenced by vehicle stock', function () {
    $user = catalogueManager();
    $brand = Brand::create(['name' => 'Brand D', 'code' => 'BRANDD']);
    $model = VehicleModel::create([
        'brand_id' => $brand->id, 'name' => 'Model D', 'code' => 'MODELD',
        'vehicle_type' => 'electric_two_wheeler',
    ]);
    $variant = VehicleVariant::create([
        'vehicle_model_id' => $model->id, 'name' => 'Standard', 'code' => 'STD',
    ]);

    $this->actingAs($user)
        ->patch(route('catalogue.variants.deactivate', $variant))
        ->assertRedirect();

    $this->assertDatabaseHas('vehicle_variants', [
        'id' => $variant->id, 'is_active' => false,
    ]);
});
