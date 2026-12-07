<?php

namespace App\Models;

use App\Enums\LeadStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lead extends Model
{
    protected $fillable = [
        'lead_number', 'customer_id', 'assigned_to', 'source',
        'interested_vehicle_variant_id', 'status', 'expected_purchase_date',
        'budget_min', 'budget_max', 'lost_reason', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => LeadStatus::class,
            'expected_purchase_date' => 'date',
            'budget_min' => 'decimal:2',
            'budget_max' => 'decimal:2',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function interestedVariant(): BelongsTo
    {
        return $this->belongsTo(VehicleVariant::class, 'interested_vehicle_variant_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(LeadActivity::class);
    }

    public function testRides(): HasMany
    {
        return $this->hasMany(TestRide::class);
    }
}
