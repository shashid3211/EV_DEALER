<?php

use App\Models\Brand;
use App\Models\User;
use App\Models\VehicleModel;
use App\Models\VehicleVariant;
use App\Models\StockLocation;
use App\Models\Vehicle;
use App\Models\VehicleMovement;
use App\Models\Colour;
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

it('transfers an in-stock vehicle and records source, destination, reason and audit', function () {
    $view = Permission::findOrCreate('vehicles.view', 'web');
    $move = Permission::findOrCreate('vehicles.move', 'web');
    $user = User::factory()->create();
    $user->givePermissionTo([$view, $move]);

    $brand = Brand::create(['name' => 'Transfer Brand', 'code' => 'TRANSFER']);
    $model = VehicleModel::create([
        'brand_id' => $brand->id, 'name' => 'Transfer Model', 'code' => 'TRANSFER-MODEL',
        'vehicle_type' => 'electric_two_wheeler',
    ]);
    $variant = VehicleVariant::create([
        'vehicle_model_id' => $model->id, 'name' => 'Transfer Variant', 'code' => 'TRANSFER-V',
    ]);
    $source = StockLocation::create(['name' => 'Source', 'code' => 'SOURCE', 'location_type' => 'warehouse']);
    $destination = StockLocation::create(['name' => 'Destination', 'code' => 'DEST', 'location_type' => 'showroom']);
    $vehicle = Vehicle::create([
        'vehicle_variant_id' => $variant->id, 'stock_location_id' => $source->id,
        'chassis_number' => 'TRANSFER-CHASSIS-001', 'status' => 'in_stock',
    ]);

    $this->actingAs($user)->post(route('vehicles.transfer', $vehicle), [
        'destination_location_id' => $destination->id,
        'reason' => 'Move stock to destination showroom',
    ])->assertRedirect();

    $this->assertDatabaseHas('vehicles', [
        'id' => $vehicle->id, 'stock_location_id' => $destination->id,
    ]);
    $this->assertDatabaseHas('vehicle_movements', [
        'vehicle_id' => $vehicle->id,
        'from_location_id' => $source->id,
        'to_location_id' => $destination->id,
        'movement_type' => 'stock_transfer',
        'notes' => 'Move stock to destination showroom',
        'moved_by' => $user->id,
    ]);
    $this->assertDatabaseHas('audit_logs', [
        'event' => 'vehicle.stock_transferred',
        'auditable_id' => $vehicle->id,
    ]);
});

it('does not transfer vehicles that are not in stock', function () {
    $move = Permission::findOrCreate('vehicles.move', 'web');
    $user = User::factory()->create();
    $user->givePermissionTo($move);

    $brand = Brand::create(['name' => 'Reserved Brand', 'code' => 'RESERVED']);
    $model = VehicleModel::create([
        'brand_id' => $brand->id, 'name' => 'Reserved Model', 'code' => 'RESERVED-MODEL',
        'vehicle_type' => 'electric_two_wheeler',
    ]);
    $variant = VehicleVariant::create([
        'vehicle_model_id' => $model->id, 'name' => 'Reserved Variant', 'code' => 'RESERVED-V',
    ]);
    $source = StockLocation::create(['name' => 'Reserved Source', 'code' => 'RES-SRC', 'location_type' => 'warehouse']);
    $destination = StockLocation::create(['name' => 'Reserved Destination', 'code' => 'RES-DEST', 'location_type' => 'warehouse']);
    $vehicle = Vehicle::create([
        'vehicle_variant_id' => $variant->id, 'stock_location_id' => $source->id,
        'chassis_number' => 'RESERVED-CHASSIS-001', 'status' => 'reserved',
    ]);

    $this->actingAs($user)->post(route('vehicles.transfer', $vehicle), [
        'destination_location_id' => $destination->id,
        'reason' => 'Attempted transfer of reserved stock',
    ])->assertSessionHasErrors('vehicle');

    $this->assertDatabaseHas('vehicles', [
        'id' => $vehicle->id, 'stock_location_id' => $source->id,
    ]);
    $this->assertDatabaseMissing('vehicle_movements', [
        'vehicle_id' => $vehicle->id, 'movement_type' => 'stock_transfer',
    ]);
});

it('rejects vehicle transfer for users without the move permission', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->post('/vehicles/1/transfer', [
        'destination_location_id' => 1,
        'reason' => 'No permission transfer attempt',
    ])->assertForbidden();
});

it('rejects transfer to the current or an inactive stock location', function () {
    $move = Permission::findOrCreate('vehicles.move', 'web');
    $user = User::factory()->create();
    $user->givePermissionTo($move);

    $brand = Brand::create(['name' => 'Location Guard Brand', 'code' => 'LOC-GUARD']);
    $model = VehicleModel::create([
        'brand_id' => $brand->id, 'name' => 'Location Guard Model', 'code' => 'LOC-GUARD-MODEL',
        'vehicle_type' => 'electric_two_wheeler',
    ]);
    $variant = VehicleVariant::create([
        'vehicle_model_id' => $model->id, 'name' => 'Location Guard Variant', 'code' => 'LOC-GUARD-V',
    ]);
    $source = StockLocation::create(['name' => 'Guard Source', 'code' => 'GUARD-SRC', 'location_type' => 'warehouse']);
    $inactive = StockLocation::create(['name' => 'Inactive Destination', 'code' => 'GUARD-INACTIVE', 'location_type' => 'warehouse', 'is_active' => false]);
    $vehicle = Vehicle::create([
        'vehicle_variant_id' => $variant->id, 'stock_location_id' => $source->id,
        'chassis_number' => 'GUARD-CHASSIS-001', 'status' => 'in_stock',
    ]);

    $this->actingAs($user)->post(route('vehicles.transfer', $vehicle), [
        'destination_location_id' => $source->id, 'reason' => 'Attempt same location transfer',
    ])->assertSessionHasErrors('destination_location_id');

    $this->post(route('vehicles.transfer', $vehicle), [
        'destination_location_id' => $inactive->id, 'reason' => 'Attempt inactive destination',
    ])->assertSessionHasErrors('destination_location_id');

    $this->assertDatabaseHas('vehicles', ['id' => $vehicle->id, 'stock_location_id' => $source->id]);
    $this->assertDatabaseMissing('vehicle_movements', ['vehicle_id' => $vehicle->id, 'movement_type' => 'stock_transfer']);
});

it('updates editable vehicle details without changing serialized identity or stock location', function () {
    $permission = Permission::findOrCreate('vehicles.update', 'web');
    $user = User::factory()->create();
    $user->givePermissionTo($permission);

    $brand = Brand::create(['name' => 'Edit Brand', 'code' => 'EDIT']);
    $model = VehicleModel::create([
        'brand_id' => $brand->id, 'name' => 'Edit Model', 'code' => 'EDIT-MODEL',
        'vehicle_type' => 'electric_two_wheeler',
    ]);
    $variant = VehicleVariant::create([
        'vehicle_model_id' => $model->id, 'name' => 'Edit Variant', 'code' => 'EDIT-V',
    ]);
    $location = StockLocation::create(['name' => 'Edit Location', 'code' => 'EDIT-LOC', 'location_type' => 'warehouse']);
    $colour = Colour::create(['name' => 'Blue', 'code' => 'BLUE', 'hex_code' => '#0000FF', 'is_active' => true]);
    $vehicle = Vehicle::create([
        'vehicle_variant_id' => $variant->id, 'stock_location_id' => $location->id,
        'chassis_number' => 'EDIT-CHASSIS-001', 'vin' => 'EDIT-VIN-001',
        'status' => 'in_stock',
    ]);

    $this->actingAs($user)->put(route('vehicles.update', $vehicle), [
        'colour_id' => $colour->id,
        'motor_serial_number' => 'MOTOR-EDIT-001',
        'manufacturing_month' => 7,
        'manufacturing_year' => 2026,
        'purchase_date' => '2026-12-01',
        'purchase_cost' => '125000.00',
        'notes' => 'Verified vehicle record',
    ])->assertRedirect();

    $this->assertDatabaseHas('vehicles', [
        'id' => $vehicle->id,
        'chassis_number' => 'EDIT-CHASSIS-001',
        'vin' => 'EDIT-VIN-001',
        'stock_location_id' => $location->id,
        'colour_id' => $colour->id,
        'motor_serial_number' => 'MOTOR-EDIT-001',
        'manufacturing_month' => 7,
        'manufacturing_year' => 2026,
        'purchase_cost' => '125000.00',
    ]);
    $this->assertDatabaseHas('audit_logs', [
        'event' => 'vehicle.updated',
        'auditable_id' => $vehicle->id,
    ]);
});

it('forbids vehicle detail updates without vehicles update permission', function () {
    $user = User::factory()->create();
    $vehicle = Vehicle::create([
        'vehicle_variant_id' => VehicleVariant::query()->value('id'),
        'chassis_number' => 'EDIT-FORBIDDEN-001',
        'status' => 'in_stock',
    ]);

    $this->actingAs($user)->put(route('vehicles.update', $vehicle), [
        'notes' => 'Unauthorized change attempt',
    ])->assertForbidden();

    $this->assertDatabaseHas('vehicles', [
        'id' => $vehicle->id,
        'chassis_number' => 'EDIT-FORBIDDEN-001',
    ]);
});
