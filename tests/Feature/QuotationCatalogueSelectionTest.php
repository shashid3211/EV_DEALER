<?php

use App\\Models\\QuotationCatalogueItem;
use App\\Models\\User;
use Spatie\\Permission\\Models\\Permission;

it('provides only active configured quotation items to quotation creation', function () {
    $permission = Permission::findOrCreate('sales.view', 'web');
    $user = User::factory()->create();
    $user->givePermissionTo($permission);

    $active = QuotationCatalogueItem::create([
        'name' => 'Vehicle Handling',
        'code' => 'VEHICLE-HANDLING',
        'description' => 'Vehicle handling charge',
        'default_unit_price' => '1250.00',
        'default_tax_rate' => null,
        'is_active' => true,
    ]);
    QuotationCatalogueItem::create([
        'name' => 'Old Accessory',
        'code' => 'OLD-ACCESSORY',
        'description' => 'Old accessory charge',
        'default_unit_price' => '500.00',
        'default_tax_rate' => null,
        'is_active' => false,
    ]);

    $this->actingAs($user)->get(route('quotations.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Sales/Quotations/Index')
            ->has('quotationItems', 1)
            ->where('quotationItems.0.id', $active->id)
            ->where('quotationItems.0.description', 'Vehicle handling charge')
        );
});
