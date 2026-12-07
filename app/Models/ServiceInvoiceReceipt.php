<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceInvoiceReceipt extends Model
{
    protected $fillable = ['service_invoice_id', 'receipt_number', 'payment_date', 'amount', 'payment_method_id', 'reference', 'recorded_by'];
    protected function casts(): array { return ['payment_date' => 'date', 'amount' => 'decimal:2']; }
    public function invoice(): BelongsTo { return $this->belongsTo(ServiceInvoice::class, 'service_invoice_id'); }
    public function paymentMethod(): BelongsTo { return $this->belongsTo(PaymentMethod::class); }
}
