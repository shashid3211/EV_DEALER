<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VehicleVariant extends Model
{
    protected $fillable = [
        'vehicle_model_id', 'name', 'code', 'battery_capacity_kwh',
        'claimed_range_km', 'motor_power_kw', 'ex_showroom_price',
        'is_active', 'specifications',
    ];

    protected function casts(): array
    {
        return [
            'battery_capacity_kwh' => 'decimal:2',
            'claimed_range_km' => 'decimal:2',
            'motor_power_kw' => 'decimal:2',
            'ex_showroom_price' => 'decimal:2',
            'is_active' => 'boolean',
            'specifications' => 'array',
        ];
    }

    public function vehicleModel(): BelongsTo
    {
        return $this->belongsTo(VehicleModel::class);
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }
}
