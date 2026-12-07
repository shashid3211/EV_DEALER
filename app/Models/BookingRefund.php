<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingRefund extends Model
{
    protected $fillable = [
        'booking_id', 'refund_number', 'amount', 'refund_date',
        'payment_method_id', 'transaction_reference', 'reason',
        'status', 'recorded_by', 'approved_by', 'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2', 'refund_date' => 'date',
            'approved_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo { return $this->belongsTo(Booking::class); }
}
