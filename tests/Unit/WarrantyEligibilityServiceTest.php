<?php

use App\Models\VehicleWarranty;
use App\Models\WarrantyPolicy;
use App\Services\WarrantyEligibilityService;
use Carbon\Carbon;

function warrantyFixture(array $policyAttributes = []): VehicleWarranty
{
    $policy = new WarrantyPolicy();
    $policy->forceFill(array_merge([
        'vehicle_km_limit' => 50000,
        'battery_km_limit' => 30000,
        'motor_km_limit' => 40000,
        'exclusions' => [],
    ], $policyAttributes));
    $warranty = new VehicleWarranty();
    $warranty->forceFill([
        'status' => 'active',
        'vehicle_coverage_start' => '2026-01-01',
        'vehicle_coverage_end' => '2028-01-01',
        'battery_coverage_start' => '2026-01-01',
        'battery_coverage_end' => '2028-01-01',
        'motor_coverage_start' => '2026-01-01',
        'motor_coverage_end' => '2028-01-01',
    ]);
    $warranty->setRelation('policy', $policy);
    return $warranty;
}

it('checks battery coverage dates and kilometre limits', function () {
    $result = app(WarrantyEligibilityService::class)->check(
        warrantyFixture(), 'battery', Carbon::parse('2026-06-01'), 12000,
    );
    expect($result['eligible'])->toBeTrue()
        ->and($result['kilometre_limit'])->toBe(30000);
});

it('rejects claims beyond the applicable kilometre limit', function () {
    $result = app(WarrantyEligibilityService::class)->check(
        warrantyFixture(), 'battery', Carbon::parse('2026-06-01'), 35000,
    );
    expect($result['eligible'])->toBeFalse()
        ->and($result['reasons'])->toContain('Odometer exceeds the policy limit of 30000 km.');
});

it('does not automatically reject an otherwise covered claim when exclusions need human review', function () {
    $result = app(WarrantyEligibilityService::class)->check(
        warrantyFixture(['exclusions' => ['water ingress', 'unauthorized modification']]),
        'vehicle', Carbon::parse('2026-06-01'), 10000,
    );
    expect($result['eligible'])->toBeTrue()
        ->and($result['requires_manual_exclusion_review'])->toBeTrue()
        ->and($result['advisories'])->not->toBeEmpty();
});

it('rejects an inactive warranty record', function () {
    $warranty = warrantyFixture();
    $warranty->status = 'expired';
    $result = app(WarrantyEligibilityService::class)->check($warranty, 'vehicle', Carbon::parse('2026-06-01'), 10000);
    expect($result['eligible'])->toBeFalse()
        ->and($result['reasons'])->toContain('Warranty record is not active.');
});
