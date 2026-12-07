<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceInvoiceLine extends Model
{
    protected $fillable = ['service_invoice_id', 'description', 'item_type', 'quantity', 'unit_rate', 'tax_rate', 'tax_amount', 'line_total'];
    protected function casts(): array
    {
        return ['quantity' => 'decimal:3', 'unit_rate' => 'decimal:2',
            'tax_rate' => 'decimal:3', 'tax_amount' => 'decimal:2', 'line_total' => 'decimal:2'];
    }
    public function invoice(): BelongsTo { return $this->belongsTo(ServiceInvoice::class, 'service_invoice_id'); }
}
