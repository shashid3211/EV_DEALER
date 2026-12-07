<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuotationItem extends Model
{
    protected $fillable = [
        'quotation_id', 'vehicle_variant_id', 'description', 'quantity',
        'unit_price', 'discount_amount', 'tax_rate', 'tax_amount', 'line_total',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2', 'discount_amount' => 'decimal:2',
            'tax_rate' => 'decimal:3', 'tax_amount' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    public function quotation(): BelongsTo { return $this->belongsTo(Quotation::class); }
    public function variant(): BelongsTo { return $this->belongsTo(VehicleVariant::class, 'vehicle_variant_id'); }
}
