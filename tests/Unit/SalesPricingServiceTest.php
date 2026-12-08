<?php

use App\Services\SalesPricingService;

it('calculates quotation totals using discounted taxable value and paise precision', function () {
    $result = app(SalesPricingService::class)->calculate([
        [
            'vehicle_variant_id' => 1,
            'description' => 'Electric scooter',
            'quantity' => 1,
            'unit_price' => '100000.00',
            'discount_amount' => '5000.00',
            'tax_rate' => '18',
        ],
    ]);

    expect($result['subtotal'])->toBe('100000.00')
        ->and($result['discount_total'])->toBe('5000.00')
        ->and($result['tax_total'])->toBe('17100.00')
        ->and($result['grand_total'])->toBe('112100.00');
});

it('rejects a line discount greater than the line gross', function () {
    app(SalesPricingService::class)->calculate([
        [
            'vehicle_variant_id' => 1,
            'description' => 'Electric scooter',
            'quantity' => 1,
            'unit_price' => '50000.00',
            'discount_amount' => '60000.00',
            'tax_rate' => '5',
        ],
    ]);
})->throws(Illuminate\Validation\ValidationException::class);


it('calculates standalone quotation lines without requiring a vehicle variant', function () {
    $result = app(SalesPricingService::class)->calculate([
        [
            'vehicle_variant_id' => null,
            'description' => 'Helmet and accessories package',
            'quantity' => 2,
            'unit_price' => '1500.00',
            'discount_amount' => '100.00',
            'tax_rate' => '18',
        ],
    ]);

    expect($result['items'][0]['vehicle_variant_id'])->toBeNull()
        ->and($result['items'][0]['description'])->toBe('Helmet and accessories package')
        ->and($result['subtotal'])->toBe('3000.00')
        ->and($result['discount_total'])->toBe('100.00')
        ->and($result['tax_total'])->toBe('522.00')
        ->and($result['grand_total'])->toBe('3422.00');
});
