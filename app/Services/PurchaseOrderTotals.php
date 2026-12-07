<?php

namespace App\Services;

class PurchaseOrderTotals
{
    public function calculate(array $items): array
    {
        $subtotalMinor = 0;
        $taxMinor = 0;
        $lines = [];

        foreach ($items as $item) {
            $quantity = number_format((float) $item['quantity'], 3, '.', '');
            [$wholeQty, $fractionQty] = array_pad(explode('.', $quantity, 2), 2, '000');
            $quantityMilli = ((int) $wholeQty * 1000) + (int) str_pad($fractionQty, 3, '0');
            $unitMinor = DecimalAmount::toMinor($item['unit_cost']);
            $baseMinor = intdiv(($quantityMilli * $unitMinor) + 500, 1000);
            $rate = $item['tax_rate'] ?? '0';
            $lineTaxMinor = DecimalAmount::taxMinor($baseMinor, $rate);

            $subtotalMinor += $baseMinor;
            $taxMinor += $lineTaxMinor;
            $lines[] = [
                ...$item,
                'quantity' => $quantity,
                'vehicle_variant_id' => $item['vehicle_variant_id'] ?? null,
                'spare_part_id' => $item['spare_part_id'] ?? null,
                'tax_rate' => number_format((float) $rate, 3, '.', ''),
                'line_total' => DecimalAmount::fromMinor($baseMinor + $lineTaxMinor),
            ];
        }

        return [
            'subtotal' => DecimalAmount::fromMinor($subtotalMinor),
            'tax_total' => DecimalAmount::fromMinor($taxMinor),
            'grand_total' => DecimalAmount::fromMinor($subtotalMinor + $taxMinor),
            'items' => $lines,
        ];
    }
}
