<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleDelivery extends Model
{
    protected $fillable = [
        'delivery_number', 'sales_order_id', 'booking_id', 'sales_invoice_id',
        'vehicle_id', 'customer_id', 'scheduled_at', 'delivered_at',
        'handover_status', 'customer_name_acknowledged', 'customer_signature_path',
        'odometer_km', 'charger_accessories_handed_over', 'documents_handed_over',
        'handover_notes', 'delivered_by', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime', 'delivered_at' => 'datetime',
            'customer_name_acknowledged' => 'boolean',
            'charger_accessories_handed_over' => 'boolean',
            'documents_handed_over' => 'boolean',
            'odometer_km' => 'decimal:2',
        ];
    }

    public function salesOrder(): BelongsTo { return $this->belongsTo(SalesOrder::class); }
    public function booking(): BelongsTo { return $this->belongsTo(Booking::class); }
    public function invoice(): BelongsTo { return $this->belongsTo(SalesInvoice::class, 'sales_invoice_id'); }
    public function vehicle(): BelongsTo { return $this->belongsTo(Vehicle::class); }
    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
}
