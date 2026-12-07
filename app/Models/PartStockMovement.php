<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartStockMovement extends Model
{
    protected $fillable = [
        'movement_number', 'spare_part_id', 'part_location_id', 'part_bin_id',
        'movement_type', 'quantity_delta', 'unit_cost', 'reference_type',
        'reference_id', 'notes', 'created_by', 'occurred_at',
    ];
    protected function casts(): array
    {
        return ['quantity_delta' => 'decimal:3', 'unit_cost' => 'decimal:2', 'occurred_at' => 'datetime'];
    }
    public function sparePart(): BelongsTo { return $this->belongsTo(SparePart::class); }
    public function location(): BelongsTo { return $this->belongsTo(PartLocation::class, 'part_location_id'); }
    public function bin(): BelongsTo { return $this->belongsTo(PartBin::class, 'part_bin_id'); }
}
