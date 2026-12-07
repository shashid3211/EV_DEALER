<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleReservation extends Model
{
    protected $fillable = [
        'vehicle_id', 'customer_id', 'booking_id', 'reserved_from',
        'expires_at', 'status', 'reserved_by', 'released_at', 'release_reason',
    ];

    protected function casts(): array
    {
        return [
            'reserved_from' => 'datetime', 'expires_at' => 'datetime',
            'released_at' => 'datetime',
        ];
    }

    public function vehicle(): BelongsTo { return $this->belongsTo(Vehicle::class); }
    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function booking(): BelongsTo { return $this->belongsTo(Booking::class); }
}
