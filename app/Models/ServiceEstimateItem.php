<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceEstimateItem extends Model
{
    protected $fillable = [
        'service_job_card_id', 'item_type', 'catalogue_item_id', 'description',
        'quantity', 'unit_rate', 'discount_amount', 'tax_rate', 'line_total',
        'approval_status', 'approved_by_customer_at',
    ];
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3', 'unit_rate' => 'decimal:2',
            'discount_amount' => 'decimal:2', 'tax_rate' => 'decimal:3',
            'line_total' => 'decimal:2', 'approved_by_customer_at' => 'datetime',
        ];
    }
    public function jobCard(): BelongsTo { return $this->belongsTo(ServiceJobCard::class, 'service_job_card_id'); }
}
