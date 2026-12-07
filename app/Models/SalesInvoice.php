<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalesInvoice extends Model
{
    protected $fillable = [
        'invoice_number', 'sales_order_id', 'booking_id', 'customer_id',
        'vehicle_id', 'invoice_date', 'status', 'subtotal', 'discount_total',
        'taxable_total', 'cgst_total', 'sgst_total', 'igst_total', 'cess_total',
        'grand_total', 'amount_received', 'balance_due', 'place_of_supply',
        'customer_gstin', 'billing_snapshot', 'issued_by', 'issued_at',
    ];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date', 'issued_at' => 'datetime',
            'subtotal' => 'decimal:2', 'discount_total' => 'decimal:2',
            'taxable_total' => 'decimal:2', 'cgst_total' => 'decimal:2',
            'sgst_total' => 'decimal:2', 'igst_total' => 'decimal:2',
            'cess_total' => 'decimal:2', 'grand_total' => 'decimal:2',
            'amount_received' => 'decimal:2', 'balance_due' => 'decimal:2',
            'billing_snapshot' => 'array',
        ];
    }

    public function salesOrder(): BelongsTo { return $this->belongsTo(SalesOrder::class); }
    public function booking(): BelongsTo { return $this->belongsTo(Booking::class); }
    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function vehicle(): BelongsTo { return $this->belongsTo(Vehicle::class); }
    public function lines(): HasMany { return $this->hasMany(SalesInvoiceLine::class); }
    public function receipts(): HasMany { return $this->hasMany(SalesInvoiceReceipt::class); }
}
