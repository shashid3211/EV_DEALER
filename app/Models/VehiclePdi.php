<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VehiclePdi extends Model
{
    protected $fillable = [
        'pdi_number', 'sales_order_id', 'booking_id', 'vehicle_id',
        'pdi_template_id', 'status', 'started_at', 'completed_at',
        'inspected_by', 'approved_by', 'approved_at', 'overall_notes',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime', 'completed_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function salesOrder(): BelongsTo { return $this->belongsTo(SalesOrder::class); }
    public function booking(): BelongsTo { return $this->belongsTo(Booking::class); }
    public function vehicle(): BelongsTo { return $this->belongsTo(Vehicle::class); }
    public function template(): BelongsTo { return $this->belongsTo(PdiTemplate::class, 'pdi_template_id'); }
    public function results(): HasMany { return $this->hasMany(VehiclePdiResult::class); }
}
