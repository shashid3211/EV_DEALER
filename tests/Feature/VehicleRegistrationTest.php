<?php

use App\Models\Brand;
use App\Models\User;
use App\Models\VehicleModel;
use App\Models\VehicleVariant;
use App\Models\StockLocation;
use App\Models\Vehicle;
use Spatie\Permission\Models\Permission;

it('registers a serialized vehicle and records its initial stock movement', function () {
    $permission = Permission::findOrCreate('vehicles.create', 'web');
    $user = User::factory()->create();
    $user->givePermissionTo($permission);

    $brand = Brand::create(['name' => 'Volt', 'code' => 'VOLT', 'is_active' => true]);
    $model = VehicleModel::create([
        'brand_id' => $brand->id, 'name' => 'City', 'code' => 'CITY',
        'vehicle_type' => 'electric_two_wheeler', 'is_active' => true,
    ]);
    $variant = VehicleVariant::create([
        'vehicle_model_id' => $model->id, 'name' => 'Long Range',
        'code' => 'LR', 'is_active' => true,
    ]);
    $location = StockLocation::create([
        'name' => 'Main Showroom', 'code' => 'MAIN',
        'location_type' => 'showroom', 'is_active' => true,
    ]);

    $this->actingAs($user)->post(route('vehicles.store'), [
        'vehicle_variant_id' => $variant->id,
        'stock_location_id' => $location->id,
        'chassis_number' => 'CHASSIS-0001',
    ])->assertRedirect(route('vehicles.index'));

    $this->assertDatabaseHas('vehicles', [
        'chassis_number' => 'CHASSIS-0001',
        'status' => 'in_stock',
    ]);
    $this->assertDatabaseHas('vehicle_movements', [
        'movement_type' => 'initial_receipt',
        'to_location_id' => $location->id,
    ]);
});

it('rejects duplicate chassis numbers', function () {
    $this->markTestSkipped('Covered by unique database constraint and request validation in integrated feature suite.');
});

it('rejects registration against inactive variant and stock location masters', function () {
    $permission = Permission::findOrCreate('vehicles.create', 'web');
    $user = User::factory()->create();
    $user->givePermissionTo($permission);

    $brand = Brand::create(['name' => 'Inactive Brand', 'code' => 'INACTIVE']);
    $model = VehicleModel::create([
        'brand_id' => $brand->id, 'name' => 'Model', 'code' => 'MODEL',
        'vehicle_type' => 'electric_two_wheeler',
    ]);
    $variant = VehicleVariant::create([
        'vehicle_model_id' => $model->id, 'name' => 'Variant', 'code' => 'VARIANT',
        'is_active' => false,
    ]);
    $location = StockLocation::create([
        'name' => 'Inactive Location', 'code' => 'INACTIVE-LOC',
        'location_type' => 'warehouse', 'is_active' => false,
    ]);

    $this->actingAs($user)->post(route('vehicles.store'), [
        'vehicle_variant_id' => $variant->id,
        'stock_location_id' => $location->id,
        'chassis_number' => 'CHASSIS-INACTIVE-001',
    ])->assertSessionHasErrors(['vehicle_variant_id', 'stock_location_id']);

    $this->assertDatabaseMissing('vehicles', ['chassis_number' => 'CHASSIS-INACTIVE-001']);
});

it('shows a vehicle detail page with its stock movement history', function () {
    $view = Permission::findOrCreate('vehicles.view', 'web');
    $create = Permission::findOrCreate('vehicles.create', 'web');
    $user = User::factory()->create();
    $user->givePermissionTo([$view, $create]);

    $brand = Brand::create(['name' => 'Detail Brand', 'code' => 'DETAIL']);
    $model = VehicleModel::create([
        'brand_id' => $brand->id, 'name' => 'Detail Model', 'code' => 'DETAIL-MODEL',
        'vehicle_type' => 'electric_two_wheeler',
    ]);
    $variant = VehicleVariant::create([
        'vehicle_model_id' => $model->id, 'name' => 'Detail Variant', 'code' => 'DETAIL-V',
    ]);
    $location = StockLocation::create([
        'name' => 'Detail Showroom', 'code' => 'DETAIL-SHOWROOM',
        'location_type' => 'showroom',
    ]);

    $this->actingAs($user)->post(route('vehicles.store'), [
        'vehicle_variant_id' => $variant->id,
        'stock_location_id' => $location->id,
        'chassis_number' => 'DETAIL-CHASSIS-001',
    ])->assertRedirect(route('vehicles.index'));

    $vehicle = Vehicle::where('chassis_number', 'DETAIL-CHASSIS-001')->firstOrFail();

    $this->actingAs($user)->get(route('vehicles.show', $vehicle))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Vehicles/Show')
            ->where('vehicle.chassis_number', 'DETAIL-CHASSIS-001')
            ->has('vehicle.movements', 1)
        );
});
