<?php

use App\Models\ServiceEstimateCatalogueItem;
use App\Models\User;
use Spatie\Permission\Models\Permission;

function serviceEstimateCatalogueManager(): User
{
    $permission = Permission::findOrCreate('settings.manage', 'web');
    $user = User::factory()->create();
    $user->givePermissionTo($permission);

    return $user;
}

it('creates a service estimate labour catalogue item and audits it', function () {
    $user = serviceEstimateCatalogueManager();

    $this->actingAs($user)->post(route('settings.service-estimate-items.store'), [
        'name' => 'Battery Diagnostic',
        'code' => 'BATTERY-DIAGNOSTIC',
        'item_type' => 'labour',
        'description' => 'Battery diagnostic labour',
        'default_unit_rate' => '650.00',
    ])->assertRedirect();

    $this->assertDatabaseHas('service_estimate_catalogue_items', [
        'name' => 'Battery Diagnostic',
        'code' => 'BATTERY-DIAGNOSTIC',
        'item_type' => 'labour',
        'description' => 'Battery diagnostic labour',
        'default_unit_rate' => '650.00',
        'is_active' => true,
    ]);
    $this->assertDatabaseHas('audit_logs', [
        'event' => 'service_estimate_catalogue_item.created',
    ]);
});

it('updates and deactivates service estimate catalogue items without deleting them', function () {
    $user = serviceEstimateCatalogueManager();
    $item = ServiceEstimateCatalogueItem::create([
        'name' => 'Inspection',
        'code' => 'SERVICE-INSPECTION',
        'item_type' => 'other',
        'description' => 'General inspection',
        'default_unit_rate' => '300.00',
        'is_active' => true,
    ]);

    $this->actingAs($user)->put(route('settings.service-estimate-items.update', $item), [
        'name' => 'Vehicle Inspection',
        'code' => 'VEHICLE-INSPECTION',
        'item_type' => 'other',
        'description' => 'Comprehensive vehicle inspection',
        'default_unit_rate' => '450.00',
    ])->assertRedirect();

    $this->assertDatabaseHas('service_estimate_catalogue_items', [
        'id' => $item->id,
        'name' => 'Vehicle Inspection',
        'default_unit_rate' => '450.00',
        'is_active' => true,
    ]);

    $this->actingAs($user)->patch(route('settings.service-estimate-items.deactivate', $item))
        ->assertRedirect();

    $this->assertDatabaseHas('service_estimate_catalogue_items', [
        'id' => $item->id,
        'is_active' => false,
    ]);
});

it('forbids users without settings permission from managing service estimate catalogue items', function () {
    $user = User::factory()->create();
    $item = ServiceEstimateCatalogueItem::create([
        'name' => 'General Labour',
        'code' => 'GENERAL-LABOUR',
        'item_type' => 'labour',
        'description' => 'General labour',
        'default_unit_rate' => '500.00',
        'is_active' => true,
    ]);

    $this->actingAs($user)->put(route('settings.service-estimate-items.update', $item), [
        'name' => 'Changed',
        'code' => 'CHANGED-LABOUR',
        'item_type' => 'labour',
        'description' => 'Changed description',
        'default_unit_rate' => '600.00',
    ])->assertForbidden();

    $this->assertDatabaseHas('service_estimate_catalogue_items', [
        'id' => $item->id,
        'name' => 'General Labour',
        'is_active' => true,
    ]);
});

it('rejects spare part type in the service estimate catalogue because parts use the spare parts catalogue', function () {
    $user = serviceEstimateCatalogueManager();

    $this->actingAs($user)->post(route('settings.service-estimate-items.store'), [
        'name' => 'Brake Pad',
        'code' => 'BRAKE-PAD',
        'item_type' => 'part',
        'description' => 'Brake pad',
        'default_unit_rate' => '100.00',
    ])->assertSessionHasErrors('item_type');

    $this->assertDatabaseMissing('service_estimate_catalogue_items', [
        'code' => 'BRAKE-PAD',
    ]);
});
