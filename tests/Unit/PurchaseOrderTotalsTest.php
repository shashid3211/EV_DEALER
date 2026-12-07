<?php

use App\Services\PurchaseOrderTotals;

it('calculates mixed inventory purchase order lines with decimal quantities and tax', function () {
    $result = app(PurchaseOrderTotals::class)->calculate([
        [
            'vehicle_variant_id' => 7,
            'description' => 'EV scooter',
            'quantity' => '2',
            'unit_cost' => '100000.00',
            'tax_rate' => '5',
        ],
        [
            'spare_part_id' => 12,
            'description' => 'Brake fluid',
            'quantity' => '2.500',
            'unit_cost' => '12.50',
            'tax_rate' => '18',
        ],
    ]);

    expect($result['subtotal'])->toBe('200031.25')
        ->and($result['tax_total'])->toBe('10005.63')
        ->and($result['grand_total'])->toBe('210036.88')
        ->and($result['items'][1]['quantity'])->toBe('2.500')
        ->and($result['items'][1]['spare_part_id'])->toBe(12)
        ->and($result['items'][1]['vehicle_variant_id'])->toBeNull();
});
