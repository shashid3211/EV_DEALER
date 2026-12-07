<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Small integer-minor-unit helper for operational money calculations.
 * Supports two decimal currency precision and percentage rates up to 3 decimals.
 */
class DecimalAmount
{
    public static function toMinor(string|int|float $amount): int
    {
        $value = number_format((float) $amount, 2, '.', '');
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '00');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    public static function fromMinor(int $minor): string
    {
        return intdiv($minor, 100).'.'.str_pad((string) abs($minor % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function taxMinor(int $baseMinor, string|int|float $percentage): int
    {
        $rate = number_format((float) $percentage, 3, '.', '');
        [$whole, $fraction] = array_pad(explode('.', $rate, 2), 2, '000');
        $basisPoints = ((int) $whole * 1000) + (int) str_pad($fraction, 3, '0');
        if ($basisPoints < 0 || $basisPoints > 100000) {
            throw new InvalidArgumentException('Tax percentage is outside the supported range.');
        }

        // percentage with three decimal places -> parts per 100,000
        return intdiv(($baseMinor * $basisPoints) + 50000, 100000);
    }
}
