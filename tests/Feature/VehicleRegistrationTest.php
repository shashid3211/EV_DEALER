<?php

use App\Models\Brand;
use App\Models\User;
use App\Models\VehicleModel;
use App\Models\VehicleVariant;
use App\Models\StockLocation;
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
