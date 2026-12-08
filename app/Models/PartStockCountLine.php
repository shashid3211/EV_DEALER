<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartStockCountLine extends Model
{
    protected $fillable = ['part_stock_count_id', 'spare_part_id', 'part_bin_id', 'system_quantity', 'counted_quantity', 'variance_quantity', 'notes'];
    protected function casts(): array
    {
        return ['system_quantity' => 'decimal:3', 'counted_quantity' => 'decimal:3', 'variance_quantity' => 'decimal:3'];
    }
    public function count(): BelongsTo { return $this->belongsTo(PartStockCount::class, 'part_stock_count_id'); }
    public function sparePart(): BelongsTo { return $this->belongsTo(SparePart::class); }
    public function bin(): BelongsTo { return $this->belongsTo(PartBin::class, 'part_bin_id'); }
}
