<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleInventoryAdjustment extends Model
{
    protected $fillable = [
        'vehicle_id', 'from_status', 'to_status', 'reason',
        'reference_number', 'adjusted_by', 'adjusted_at',
    ];

    protected function casts(): array
    {
        return ['adjusted_at' => 'datetime'];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function adjustedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'adjusted_by');
    }
}
