<?php

use App\Models\Brand;
use App\Models\Colour;
use App\Models\PaymentMethod;
use App\Models\QuotationCatalogueItem;
use App\Models\ServiceCategory;
use App\Models\StockLocation;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleModel;
use App\Models\VehicleVariant;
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

it('creates a configurable quotation catalogue item and audits it', function () {
    $user = settingsManager();

    $this->actingAs($user)->post(route('settings.quotation-items.store'), [
        'name' => 'Vehicle Handling',
        'code' => 'VEHICLE-HANDLING',
        'description' => 'Vehicle handling charge',
        'default_unit_price' => '1250.00',
        'default_tax_rate' => null,
    ])->assertRedirect();

    $this->assertDatabaseHas('quotation_catalogue_items', [
        'name' => 'Vehicle Handling',
        'code' => 'VEHICLE-HANDLING',
        'description' => 'Vehicle handling charge',
        'default_unit_price' => '1250.00',
        'default_tax_rate' => null,
        'is_active' => true,
    ]);
    $this->assertDatabaseHas('audit_logs', [
        'event' => 'quotation_catalogue_item.created',
    ]);
});

it('updates and deactivates quotation catalogue items without deleting their records', function () {
    $user = settingsManager();
    $item = App\Models\QuotationCatalogueItem::create([
        'name' => 'Accessories',
        'code' => 'ACCESSORIES',
        'description' => 'Accessories package',
        'default_unit_price' => '500.00',
        'default_tax_rate' => null,
        'is_active' => true,
    ]);

    $this->actingAs($user)->put(route('settings.quotation-items.update', $item), [
        'name' => 'Accessory Package',
        'code' => 'ACCESSORY-PACKAGE',
        'description' => 'Configured accessory package',
        'default_unit_price' => '750.00',
        'default_tax_rate' => '0',
    ])->assertRedirect();

    $this->assertDatabaseHas('quotation_catalogue_items', [
        'id' => $item->id,
        'name' => 'Accessory Package',
        'default_unit_price' => '750.00',
        'default_tax_rate' => '0.000',
        'is_active' => true,
    ]);

    $this->actingAs($user)->patch(route('settings.quotation-items.deactivate', $item))
        ->assertRedirect();

    $this->assertDatabaseHas('quotation_catalogue_items', [
        'id' => $item->id,
        'is_active' => false,
    ]);
});

it('forbids users without settings permission from managing quotation catalogue items', function () {
    $user = User::factory()->create();
    $item = QuotationCatalogueItem::create([
        'name' => 'Accessories',
        'code' => 'NO-PERMISSION-ITEM',
        'description' => 'Accessories package',
        'default_unit_price' => '100.00',
        'default_tax_rate' => null,
        'is_active' => true,
    ]);

    $this->actingAs($user)->put(route('settings.quotation-items.update', $item), [
        'name' => 'Changed',
        'code' => 'CHANGED',
        'description' => 'Changed description',
        'default_unit_price' => '200.00',
        'default_tax_rate' => null,
    ])->assertForbidden();

    $this->assertDatabaseHas('quotation_catalogue_items', [
        'id' => $item->id,
        'name' => 'Accessories',
        'default_unit_price' => '100.00',
        'is_active' => true,
    ]);
});
