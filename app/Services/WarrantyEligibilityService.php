<?php
namespace App\Services;

use App\Models\VehicleWarranty;
use Carbon\CarbonInterface;

class WarrantyEligibilityService
{
    public function check(
        VehicleWarranty $warranty,
        string $componentType,
        ?CarbonInterface $failureDate = null,
        ?float $odometerKm = null,
    ): array {
        $date = $failureDate ?? now();
        $policy = $warranty->policy;
        $startField = match ($componentType) {
            'battery' => 'battery_coverage_start',
            'motor' => 'motor_coverage_start',
            default => 'vehicle_coverage_start',
        };
        $endField = match ($componentType) {
            'battery' => 'battery_coverage_end',
            'motor' => 'motor_coverage_end',
            default => 'vehicle_coverage_end',
        };
        $limitField = match ($componentType) {
            'battery' => 'battery_km_limit',
            'motor' => 'motor_km_limit',
            default => 'vehicle_km_limit',
        };

        $start = $warranty->{$startField};
        $end = $warranty->{$endField};
        $reasons = [];
        if ($warranty->status !== 'active') $reasons[] = 'Warranty record is not active.';
        if (! $start || ! $end || $date->lt($start) || $date->gt($end)) {
            $reasons[] = 'Failure date is outside the recorded coverage period.';
        }

        $kmLimit = $policy?->{$limitField};
        if ($kmLimit !== null) {
            if ($odometerKm === null) $reasons[] = 'Odometer reading is required because this policy has a kilometre limit.';
            elseif ($odometerKm > (float) $kmLimit) $reasons[] = "Odometer exceeds the policy limit of {$kmLimit} km.";
        }

        $exclusions = $policy?->exclusions ?? [];
        // Exclusions are not auto-interpreted: keep preliminary coverage result separate
        // from the mandatory human/OEM exclusion review.
        $manualReview = ! empty($exclusions);

        return [
            'eligible' => count($reasons) === 0,
            'reasons' => $reasons,
            'coverage_start' => $start?->toDateString(),
            'coverage_end' => $end?->toDateString(),
            'odometer_km' => $odometerKm,
            'kilometre_limit' => $kmLimit,
            'requires_manual_oem_confirmation' => true,
            'requires_manual_exclusion_review' => $manualReview,
            'advisories' => $manualReview ? ['Policy exclusions must be reviewed by an authorized warranty executive and OEM.'] : [],
        ];
    }
}
