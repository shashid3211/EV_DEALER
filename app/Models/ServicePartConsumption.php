<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServicePartConsumption extends Model
{
    protected $fillable = [
        'service_job_card_id', 'spare_part_id', 'part_location_id', 'part_bin_id',
        'stock_movement_id', 'quantity', 'quantity_returned', 'unit_cost', 'issued_at', 'issued_by',
        'reversed_at', 'reversed_by',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'quantity_returned' => 'decimal:3',
            'unit_cost' => 'decimal:2',
            'issued_at' => 'datetime',
            'reversed_at' => 'datetime',
        ];
    }

    public function jobCard(): BelongsTo
    {
        return $this->belongsTo(ServiceJobCard::class, 'service_job_card_id');
    }

    public function sparePart(): BelongsTo
    {
        return $this->belongsTo(SparePart::class);
    }

    public function stockMovement(): BelongsTo
    {
        return $this->belongsTo(PartStockMovement::class, 'stock_movement_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(PartLocation::class, 'part_location_id');
    }

    public function bin(): BelongsTo
    {
        return $this->belongsTo(PartBin::class, 'part_bin_id');
    }
}
