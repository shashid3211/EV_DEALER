<?php

namespace App\Services;

use App\Models\Vehicle;
use App\Models\WarrantyPolicy;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

/** Resolves the most specific active policy applicable to a delivered vehicle. */
class WarrantyPolicyResolver
{
    public function resolve(Vehicle $vehicle, CarbonInterface $deliveryDate): WarrantyPolicy
    {
        $vehicle->loadMissing('variant.vehicleModel.brand');
        $variant = $vehicle->variant;
        $model = $variant?->vehicleModel;
        $brand = $model?->brand;

        if (! $variant || ! $model || ! $brand) {
            throw ValidationException::withMessages([
                'warranty_policy' => 'The delivered vehicle is missing its brand, model or variant association. Warranty cannot be activated.',
            ]);
        }

        $date = $deliveryDate->toDateString();
        $policies = WarrantyPolicy::query()
            ->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('effective_from')->orWhereDate('effective_from', '<=', $date))
            ->where(fn (Builder $q) => $q->whereNull('effective_until')->orWhereDate('effective_until', '>=', $date))
            ->where(fn (Builder $q) => $q->whereNull('brand_id')->orWhere('brand_id', $brand->id))
            ->where(fn (Builder $q) => $q->whereNull('vehicle_model_id')->orWhere('vehicle_model_id', $model->id))
            ->where(fn (Builder $q) => $q->whereNull('variant_id')->orWhere('variant_id', $variant->id))
            ->get();

        $policy = $policies->sort(function (WarrantyPolicy $a, WarrantyPolicy $b) {
            $score = fn (WarrantyPolicy $p) => (int) ($p->brand_id !== null)
                + (int) ($p->vehicle_model_id !== null)
                + (int) ($p->variant_id !== null);
            return ($score($b) <=> $score($a))
                ?: (($b->effective_from?->timestamp ?? 0) <=> ($a->effective_from?->timestamp ?? 0))
                ?: ($b->id <=> $a->id);
        })->first();

        if (! $policy) {
            throw ValidationException::withMessages([
                'warranty_policy' => "No active warranty policy matches {$brand->name} / {$model->name} / {$variant->name} for delivery date {$date}.",
            ]);
        }

        return $policy;
    }
}
