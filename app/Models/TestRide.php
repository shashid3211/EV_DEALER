<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TestRide extends Model
{
    protected $fillable = [
        'test_ride_number', 'lead_id', 'customer_id', 'vehicle_id',
        'scheduled_at', 'started_at', 'completed_at', 'assigned_to',
        'odometer_start_km', 'odometer_end_km', 'licence_verified',
        'consent_recorded', 'status', 'customer_feedback', 'staff_notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'licence_verified' => 'boolean',
            'consent_recorded' => 'boolean',
            'odometer_start_km' => 'decimal:2',
            'odometer_end_km' => 'decimal:2',
        ];
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
}
