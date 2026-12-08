<?php

use App\Models\InvoiceCatalogueItem;
use App\Models\User;
use Spatie\Permission\Models\Permission;

function invoiceCatalogueManager(): User
{
    $permission = Permission::findOrCreate('settings.manage', 'web');
    $user = User::factory()->create();
    $user->givePermissionTo($permission);

    return $user;
}

it('creates an invoice catalogue item and records an audit event', function () {
    $user = invoiceCatalogueManager();

    $this->actingAs($user)->post(route('settings.invoice-items.store'), [
        'name' => 'Registration Charge',
        'code' => 'REGISTRATION-CHARGE',
        'description' => 'Vehicle registration charge',
        'default_unit_price' => '1800.00',
        'default_tax_rate' => null,
    ])->assertRedirect();

    $this->assertDatabaseHas('invoice_catalogue_items', [
        'name' => 'Registration Charge',
        'code' => 'REGISTRATION-CHARGE',
        'description' => 'Vehicle registration charge',
        'default_unit_price' => '1800.00',
        'default_tax_rate' => null,
        'is_active' => true,
    ]);
    $this->assertDatabaseHas('audit_logs', [
        'event' => 'invoice_catalogue_item.created',
    ]);
});

it('updates and deactivates an invoice catalogue item without deleting it', function () {
    $user = invoiceCatalogueManager();
    $item = InvoiceCatalogueItem::create([
        'name' => 'Accessories',
        'code' => 'INVOICE-ACCESSORIES',
        'description' => 'Accessories package',
        'default_unit_price' => '500.00',
        'default_tax_rate' => null,
        'is_active' => true,
    ]);

    $this->actingAs($user)->put(route('settings.invoice-items.update', $item), [
        'name' => 'Accessory Package',
        'code' => 'INVOICE-ACCESSORY-PACKAGE',
        'description' => 'Configured accessory package',
        'default_unit_price' => '750.00',
        'default_tax_rate' => '0',
    ])->assertRedirect();

    $this->assertDatabaseHas('invoice_catalogue_items', [
        'id' => $item->id,
        'name' => 'Accessory Package',
        'default_unit_price' => '750.00',
        'default_tax_rate' => '0.000',
        'is_active' => true,
    ]);

    $this->actingAs($user)->patch(route('settings.invoice-items.deactivate', $item))
        ->assertRedirect();

    $this->assertDatabaseHas('invoice_catalogue_items', [
        'id' => $item->id,
        'is_active' => false,
    ]);
});

it('forbids users without settings permission from managing invoice catalogue items', function () {
    $user = User::factory()->create();
    $item = InvoiceCatalogueItem::create([
        'name' => 'Delivery Charge',
        'code' => 'INVOICE-DELIVERY',
        'description' => 'Vehicle delivery charge',
        'default_unit_price' => '900.00',
        'default_tax_rate' => null,
        'is_active' => true,
    ]);

    $this->actingAs($user)->put(route('settings.invoice-items.update', $item), [
        'name' => 'Changed',
        'code' => 'CHANGED-INVOICE',
        'description' => 'Changed description',
        'default_unit_price' => '1000.00',
        'default_tax_rate' => null,
    ])->assertForbidden();

    $this->assertDatabaseHas('invoice_catalogue_items', [
        'id' => $item->id,
        'name' => 'Delivery Charge',
        'is_active' => true,
    ]);
});
