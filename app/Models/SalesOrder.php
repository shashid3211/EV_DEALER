<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalesOrder extends Model
{
    protected $fillable = [
        'sales_order_number', 'booking_id', 'customer_id', 'vehicle_id',
        'status', 'order_date', 'subtotal', 'discount_total', 'tax_total',
        'grand_total', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'order_date' => 'date', 'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2', 'tax_total' => 'decimal:2',
            'grand_total' => 'decimal:2',
        ];
    }

    public function booking(): BelongsTo { return $this->belongsTo(Booking::class); }
    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function vehicle(): BelongsTo { return $this->belongsTo(Vehicle::class); }
    public function items(): HasMany { return $this->hasMany(SalesOrderItem::class); }
    public function vehiclePdis(): HasMany { return $this->hasMany(VehiclePdi::class); }
}
