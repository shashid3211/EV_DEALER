<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

class SalesPricingService
{
    /**
     * Input prices and discounts are decimal strings. Tax is applied to the
     * discounted taxable base. Returns currency values rounded to paise.
     */
    public function calculate(array $items): array
    {
        $subtotal = 0;
        $discountTotal = 0;
        $taxTotal = 0;
        $normalized = [];

        foreach ($items as $item) {
            $qty = (int) $item['quantity'];
            $unit = DecimalAmount::toMinor($item['unit_price']);
            $gross = $qty * $unit;
            $discount = DecimalAmount::toMinor($item['discount_amount'] ?? '0');
            if ($discount > $gross) {
                throw ValidationException::withMessages([
                    'items' => 'A line discount cannot exceed that line gross amount.',
                ]);
            }
            $taxable = $gross - $discount;
            $tax = DecimalAmount::taxMinor($taxable, $item['tax_rate'] ?? '0');

            $subtotal += $gross;
            $discountTotal += $discount;
            $taxTotal += $tax;

            $normalized[] = [
                ...$item,
                'tax_amount' => DecimalAmount::fromMinor($tax),
                'line_total' => DecimalAmount::fromMinor($taxable + $tax),
            ];
        }

        return [
            'subtotal' => DecimalAmount::fromMinor($subtotal),
            'discount_total' => DecimalAmount::fromMinor($discountTotal),
            'tax_total' => DecimalAmount::fromMinor($taxTotal),
            'grand_total' => DecimalAmount::fromMinor($subtotal - $discountTotal + $taxTotal),
            'items' => $normalized,
        ];
    }
}
