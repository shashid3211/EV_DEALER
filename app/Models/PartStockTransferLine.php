<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartStockTransferLine extends Model
{
    protected $fillable = ['part_stock_transfer_id', 'spare_part_id', 'source_part_bin_id', 'destination_part_bin_id', 'quantity_requested', 'quantity_dispatched', 'quantity_received'];
    protected function casts(): array
    {
        return ['quantity_requested' => 'decimal:3', 'quantity_dispatched' => 'decimal:3', 'quantity_received' => 'decimal:3'];
    }
    public function transfer(): BelongsTo { return $this->belongsTo(PartStockTransfer::class, 'part_stock_transfer_id'); }
    public function sparePart(): BelongsTo { return $this->belongsTo(SparePart::class); }
}
