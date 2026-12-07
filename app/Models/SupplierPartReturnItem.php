<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierPartReturnItem extends Model
{
    protected $fillable = ['supplier_part_return_id', 'spare_part_id', 'part_bin_id', 'quantity', 'unit_cost'];
    protected function casts(): array { return ['quantity' => 'decimal:3', 'unit_cost' => 'decimal:2']; }
    public function supplierPartReturn(): BelongsTo { return $this->belongsTo(SupplierPartReturn::class); }
    public function sparePart(): BelongsTo { return $this->belongsTo(SparePart::class); }
    public function bin(): BelongsTo { return $this->belongsTo(PartBin::class, 'part_bin_id'); }
}
