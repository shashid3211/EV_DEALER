<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceInvoice extends Model
{
    protected $fillable = [
        'invoice_number', 'service_job_card_id', 'customer_id', 'vehicle_id',
        'invoice_date', 'status', 'subtotal', 'discount_total', 'tax_total',
        'grand_total', 'amount_received', 'balance_due', 'issued_by', 'issued_at',
    ];
    protected function casts(): array
    {
        return ['invoice_date' => 'date', 'issued_at' => 'datetime',
            'subtotal' => 'decimal:2', 'discount_total' => 'decimal:2',
            'tax_total' => 'decimal:2', 'grand_total' => 'decimal:2',
            'amount_received' => 'decimal:2', 'balance_due' => 'decimal:2'];
    }
    public function jobCard(): BelongsTo { return $this->belongsTo(ServiceJobCard::class, 'service_job_card_id'); }
    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function vehicle(): BelongsTo { return $this->belongsTo(Vehicle::class); }
    public function lines(): HasMany { return $this->hasMany(ServiceInvoiceLine::class); }
    public function receipts(): HasMany { return $this->hasMany(ServiceInvoiceReceipt::class); }
}
