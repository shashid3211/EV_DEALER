<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrder extends Model
{
    protected $fillable = [
        'po_number', 'supplier_id', 'order_date', 'expected_date',
        'status', 'subtotal', 'tax_total', 'grand_total', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'order_date' => 'date', 'expected_date' => 'date',
            'subtotal' => 'decimal:2', 'tax_total' => 'decimal:2',
            'grand_total' => 'decimal:2',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }
}
