<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupplierPartReturn extends Model
{
    protected $fillable = ['return_number', 'supplier_id', 'purchase_order_id', 'part_location_id', 'status', 'reason', 'returned_at', 'created_by'];
    protected function casts(): array { return ['returned_at' => 'datetime']; }
    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class); }
    public function purchaseOrder(): BelongsTo { return $this->belongsTo(PurchaseOrder::class); }
    public function location(): BelongsTo { return $this->belongsTo(PartLocation::class, 'part_location_id'); }
    public function items(): HasMany { return $this->hasMany(SupplierPartReturnItem::class); }
}
