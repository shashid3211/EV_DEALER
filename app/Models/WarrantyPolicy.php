<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarrantyPolicy extends Model
{
    protected $fillable = [
        'name', 'brand_id', 'vehicle_model_id', 'variant_id', 'is_active',
        'vehicle_months', 'battery_months', 'motor_months',
        'vehicle_km_limit', 'battery_km_limit', 'motor_km_limit',
        'terms', 'exclusions', 'effective_from', 'effective_until',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'effective_from' => 'date', 'effective_until' => 'date',
            'terms' => 'array', 'exclusions' => 'array',
        ];
    }

    public function claims(): HasMany { return $this->hasMany(WarrantyClaim::class); }
    public function brand(): BelongsTo { return $this->belongsTo(Brand::class); }
    public function vehicleModel(): BelongsTo { return $this->belongsTo(VehicleModel::class); }
    public function variant(): BelongsTo { return $this->belongsTo(VehicleVariant::class, 'variant_id'); }
}
