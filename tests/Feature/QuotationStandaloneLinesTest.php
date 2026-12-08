<?php

use App\\Models\\Customer;
use App\\Models\\DocumentSequence;
use App\\Models\\Quotation;
use App\\Models\\User;
use Spatie\\Permission\\Models\\Permission;

it('creates and persists multiple standalone quotation lines with calculated snapshots', function () {
    $permission = Permission::findOrCreate('sales.create', 'web');
    $user = User::factory()->create();
    $user->givePermissionTo($permission);

    $customer = Customer::create([
        'customer_code' => 'QST-CUSTOMER-001',
        'customer_type' => 'individual',
        'first_name' => 'Test Customer',
        'phone' => '9000000001',
        'is_active' => true,
    ]);

    DocumentSequence::create([
        'document_type' => 'quotation',
        'next_number' => 1,
        'prefix' => 'QUO-',
        'padding' => 6,
    ]);

    $this->actingAs($user)->post(route('quotations.store'), [
        'customer_id' => $customer->id,
        'valid_until' => now()->addDays(7)->toDateString(),
        'notes' => 'Standalone quotation lines',
        'items' => [
            [
                'vehicle_variant_id' => null,
                'description' => 'Helmet package',
                'quantity' => 2,
                'unit_price' => '1500.00',
                'discount_amount' => '100.00',
                'tax_rate' => '18',
            ],
            [
                'vehicle_variant_id' => null,
                'description' => 'Handling charge',
                'quantity' => 1,
                'unit_price' => '500.00',
                'discount_amount' => '0',
                'tax_rate' => '18',
            ],
        ],
    ])->assertRedirect();

    $quotation = Quotation::query()->with('items')->firstOrFail();

    expect($quotation->items)->toHaveCount(2)
        ->and($quotation->items[0]->vehicle_variant_id)->toBeNull()
        ->and($quotation->items[0]->description)->toBe('Helmet package')
        ->and($quotation->items[1]->vehicle_variant_id)->toBeNull()
        ->and($quotation->subtotal)->toBe('3500.00')
        ->and($quotation->discount_total)->toBe('100.00')
        ->and($quotation->tax_total)->toBe('612.00')
        ->and($quotation->grand_total)->toBe('4012.00');
});
