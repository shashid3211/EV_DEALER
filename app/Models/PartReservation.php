<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartReservation extends Model
{
    protected $fillable = [
        'reservation_number', 'spare_part_id', 'part_location_id', 'part_bin_id',
        'service_job_card_id', 'quantity', 'quantity_issued', 'status', 'expires_at', 'reserved_by',
        'released_at', 'issued_at',
    ];
    protected function casts(): array
    {
        return ['quantity' => 'decimal:3', 'quantity_issued' => 'decimal:3', 'expires_at' => 'datetime', 'released_at' => 'datetime', 'issued_at' => 'datetime'];
    }
    public function sparePart(): BelongsTo { return $this->belongsTo(SparePart::class); }
    public function jobCard(): BelongsTo { return $this->belongsTo(ServiceJobCard::class, 'service_job_card_id'); }
    public function location(): BelongsTo { return $this->belongsTo(PartLocation::class, 'part_location_id'); }
}
