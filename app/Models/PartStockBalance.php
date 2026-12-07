<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartStockBalance extends Model
{
    protected $fillable = ['spare_part_id', 'part_location_id', 'part_bin_id', 'quantity_on_hand', 'quantity_reserved'];
    protected $appends = ['available_quantity'];
    protected function casts(): array
    {
        return ['quantity_on_hand' => 'decimal:3', 'quantity_reserved' => 'decimal:3'];
    }
    public function sparePart(): BelongsTo { return $this->belongsTo(SparePart::class); }
    public function location(): BelongsTo { return $this->belongsTo(PartLocation::class, 'part_location_id'); }
    public function bin(): BelongsTo { return $this->belongsTo(PartBin::class, 'part_bin_id'); }
    public function getAvailableQuantityAttribute(): float
    {
        return max(0, (float) $this->quantity_on_hand - (float) $this->quantity_reserved);
    }
}
