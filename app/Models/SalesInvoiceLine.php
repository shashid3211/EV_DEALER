<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesInvoiceLine extends Model
{
    protected $fillable = [
        'sales_invoice_id', 'description', 'hsn_sac', 'quantity',
        'unit_price', 'discount_amount', 'taxable_value', 'tax_rate',
        'cgst_amount', 'sgst_amount', 'igst_amount', 'cess_amount', 'line_total',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2', 'discount_amount' => 'decimal:2',
            'taxable_value' => 'decimal:2', 'tax_rate' => 'decimal:3',
            'cgst_amount' => 'decimal:2', 'sgst_amount' => 'decimal:2',
            'igst_amount' => 'decimal:2', 'cess_amount' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    public function invoice(): BelongsTo { return $this->belongsTo(SalesInvoice::class, 'sales_invoice_id'); }
}
