<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleWarranty extends Model
{
    protected $fillable = [
        'vehicle_id', 'customer_id', 'sales_invoice_id', 'vehicle_delivery_id',
        'warranty_policy_id', 'warranty_number', 'activated_at',
        'vehicle_coverage_start', 'vehicle_coverage_end', 'battery_coverage_start',
        'battery_coverage_end', 'motor_coverage_start', 'motor_coverage_end',
        'status', 'activation_source',
    ];

    protected function casts(): array
    {
        return [
            'activated_at' => 'datetime',
            'vehicle_coverage_start' => 'date', 'vehicle_coverage_end' => 'date',
            'battery_coverage_start' => 'date', 'battery_coverage_end' => 'date',
            'motor_coverage_start' => 'date', 'motor_coverage_end' => 'date',
        ];
    }

    public function vehicle(): BelongsTo { return $this->belongsTo(Vehicle::class); }
    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function invoice(): BelongsTo { return $this->belongsTo(SalesInvoice::class, 'sales_invoice_id'); }
    public function delivery(): BelongsTo { return $this->belongsTo(VehicleDelivery::class, 'vehicle_delivery_id'); }
    public function policy(): BelongsTo { return $this->belongsTo(WarrantyPolicy::class, 'warranty_policy_id'); }
}
