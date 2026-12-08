<?php

namespace App\Models;

use App\Enums\VehicleStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
    protected $fillable = [
        'vehicle_variant_id', 'colour_id', 'stock_location_id',
        'vin', 'chassis_number', 'motor_serial_number',
        'manufacturing_month', 'manufacturing_year', 'purchase_date',
        'purchase_cost', 'status', 'current_customer_id', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'purchase_cost' => 'decimal:2',
            'status' => VehicleStatus::class,
        ];
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(VehicleVariant::class, 'vehicle_variant_id');
    }

    public function colour(): BelongsTo
    {
        return $this->belongsTo(Colour::class);
    }

    public function stockLocation(): BelongsTo
    {
        return $this->belongsTo(StockLocation::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'current_customer_id');
    }

    public function componentInstallations(): HasMany
    {
        return $this->hasMany(VehicleComponentInstallation::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(VehicleMovement::class);
    }
}
