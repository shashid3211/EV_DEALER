<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarrantyClaimEvent extends Model
{
    protected $fillable = [
        'warranty_claim_id', 'event_type', 'from_status', 'to_status',
        'notes', 'oem_reference', 'amount', 'recorded_by', 'occurred_at',
    ];
    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'occurred_at' => 'datetime'];
    }
    public function claim(): BelongsTo { return $this->belongsTo(WarrantyClaim::class, 'warranty_claim_id'); }
}
