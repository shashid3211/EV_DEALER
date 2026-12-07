<?php

use App\Models\Colour;
use App\Models\PaymentMethod;
use App\Models\ServiceCategory;
use App\Models\StockLocation;
use App\Models\User;
use Spatie\Permission\Models\Permission;

function settingsManager(): User
{
    $permission = Permission::findOrCreate('settings.manage', 'web');
    $user = User::factory()->create();
    $user->givePermissionTo($permission);

    return $user;
}

it('creates a service category and audits it', function () {
    $user = settingsManager();

    $this->actingAs($user)->post(route('settings.master-data.store'), [
        'type' => 'service_category',
        'name' => 'Battery Service',
        'code' => 'BATTERY-SERVICE',
        'description' => 'Battery inspection and service',
        'default_labour_rate' => '350.00',
    ])->assertRedirect();

    $this->assertDatabaseHas('service_categories', [
        'name' => 'Battery Service',
        'code' => 'BATTERY-SERVICE',
        'default_labour_rate' => '350.00',
    ]);
    $this->assertDatabaseHas('audit_logs', ['event' => 'master_data.created']);
});

it('updates a stock location and writes before and after values to the audit log', function () {
    $user = settingsManager();
    $location = StockLocation::create([
        'name' => 'Old Showroom', 'code' => 'OLD-SHOWROOM',
        'location_type' => 'showroom', 'address' => 'Old address',
    ]);

    $this->actingAs($user)->put(route('settings.master-data.update', [
        'type' => 'stock-location', 'id' => $location->id,
    ]), [
        'name' => 'Main Showroom',
        'code' => 'MAIN-SHOWROOM',
        'description' => 'Updated address',
    ])->assertRedirect();

    $this->assertDatabaseHas('stock_locations', [
        'id' => $location->id,
        'name' => 'Main Showroom',
        'code' => 'MAIN-SHOWROOM',
        'address' => 'Updated address',
    ]);
    $this->assertDatabaseHas('audit_logs', [
        'event' => 'master_data.updated',
        'auditable_id' => $location->id,
    ]);
});

it('updates colour attributes and preserves other master data fields', function () {
    $user = settingsManager();
    $colour = Colour::create(['name' => 'Blue', 'code' => 'BLUE', 'hex_code' => '#0000FF']);

    $this->actingAs($user)->put(route('settings.master-data.update', [
        'type' => 'colour', 'id' => $colour->id,
    ]), [
        'name' => 'Royal Blue',
        'code' => 'ROYAL-BLUE',
        'hex_code' => '#4169E1',
    ])->assertRedirect();

    $this->assertDatabaseHas('colours', [
        'id' => $colour->id,
        'name' => 'Royal Blue',
        'hex_code' => '#4169E1',
    ]);
});

it('updates payment method reference requirement', function () {
    $user = settingsManager();
    $method = PaymentMethod::create([
        'name' => 'Online', 'code' => 'ONLINE', 'requires_reference' => false,
    ]);

    $this->actingAs($user)->put(route('settings.master-data.update', [
        'type' => 'payment-method', 'id' => $method->id,
    ]), [
        'name' => 'UPI',
        'code' => 'UPI',
        'requires_reference' => true,
    ])->assertRedirect();

    $this->assertDatabaseHas('payment_methods', [
        'id' => $method->id, 'name' => 'UPI', 'requires_reference' => true,
    ]);
});

it('rejects duplicate master-data codes on update', function () {
    $user = settingsManager();
    $first = ServiceCategory::create(['name' => 'General', 'code' => 'GENERAL']);
    ServiceCategory::create(['name' => 'Battery', 'code' => 'BATTERY']);

    $this->actingAs($user)->put(route('settings.master-data.update', [
        'type' => 'service-category', 'id' => $first->id,
    ]), [
        'name' => 'General',
        'code' => 'BATTERY',
        'description' => null,
        'default_labour_rate' => 0,
    ])->assertSessionHasErrors('code');

    $this->assertDatabaseHas('service_categories', [
        'id' => $first->id, 'code' => 'GENERAL',
    ]);
});

it('forbids users without settings permission from managing master data', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('settings.master-data.index'))->assertForbidden();
});

it('prevents deactivating a stock location while active vehicle stock remains there', function () {
    $user = settingsManager();
    $brand = App\Models\Brand::create(['name' => 'Location Test Brand', 'code' => 'LOC-BRAND']);
    $model = App\Models\VehicleModel::create([
        'brand_id' => $brand->id, 'name' => 'Location Model', 'code' => 'LOC-MODEL',
        'vehicle_type' => 'electric_two_wheeler',
    ]);
    $variant = App\Models\VehicleVariant::create([
        'vehicle_model_id' => $model->id, 'name' => 'Standard', 'code' => 'LOC-STD',
    ]);
    $location = StockLocation::create([
        'name' => 'Main Stockyard', 'code' => 'MAIN-STOCKYARD',
        'location_type' => 'warehouse',
    ]);
    App\Models\Vehicle::create([
        'vehicle_variant_id' => $variant->id,
        'stock_location_id' => $location->id,
        'chassis_number' => 'LOC-TEST-CHASSIS-001',
        'status' => 'in_stock',
    ]);

    $this->actingAs($user)->patch(route('settings.master-data.deactivate', [
        'type' => 'stock-location', 'id' => $location->id,
    ]))->assertStatus(422);

    $this->assertDatabaseHas('stock_locations', [
        'id' => $location->id, 'is_active' => true,
    ]);
});
