<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    protected $fillable = [
        'booking_number', 'quotation_id', 'customer_id', 'vehicle_id',
        'booking_date', 'expected_delivery_date', 'status', 'vehicle_price',
        'discount_amount', 'tax_amount', 'on_road_total', 'advance_required',
        'advance_received', 'balance_due', 'cancellation_reason',
        'created_by', 'cancelled_by', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date', 'expected_delivery_date' => 'date',
            'vehicle_price' => 'decimal:2', 'discount_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2', 'on_road_total' => 'decimal:2',
            'advance_required' => 'decimal:2', 'advance_received' => 'decimal:2',
            'balance_due' => 'decimal:2', 'cancelled_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function quotation(): BelongsTo { return $this->belongsTo(Quotation::class); }
    public function vehicle(): BelongsTo { return $this->belongsTo(Vehicle::class); }
    public function payments(): HasMany { return $this->hasMany(BookingPayment::class); }
    public function salesOrder(): HasOne { return $this->hasOne(SalesOrder::class); }
}
