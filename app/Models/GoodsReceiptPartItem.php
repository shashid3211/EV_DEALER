<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GoodsReceiptPartItem extends Model
{
    protected $fillable = [
        'goods_receipt_id', 'purchase_order_item_id', 'spare_part_id',
        'part_location_id', 'part_bin_id', 'quantity_received', 'unit_cost', 'remarks',
    ];

    protected function casts(): array
    {
        return ['quantity_received' => 'decimal:3', 'unit_cost' => 'decimal:2'];
    }

    public function goodsReceipt(): BelongsTo { return $this->belongsTo(GoodsReceipt::class); }
    public function purchaseOrderItem(): BelongsTo { return $this->belongsTo(PurchaseOrderItem::class); }
    public function sparePart(): BelongsTo { return $this->belongsTo(SparePart::class); }
    public function location(): BelongsTo { return $this->belongsTo(PartLocation::class, 'part_location_id'); }
    public function bin(): BelongsTo { return $this->belongsTo(PartBin::class, 'part_bin_id'); }
}
