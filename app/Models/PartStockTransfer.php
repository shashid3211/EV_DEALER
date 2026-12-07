<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartStockTransfer extends Model
{
    protected $fillable = [
        'transfer_number', 'from_location_id', 'to_location_id', 'status',
        'requested_by', 'approved_by', 'dispatched_at', 'received_at', 'notes',
    ];
    protected function casts(): array
    {
        return ['dispatched_at' => 'datetime', 'received_at' => 'datetime'];
    }
    public function lines(): HasMany { return $this->hasMany(PartStockTransferLine::class); }
    public function fromLocation(): BelongsTo { return $this->belongsTo(PartLocation::class, 'from_location_id'); }
    public function toLocation(): BelongsTo { return $this->belongsTo(PartLocation::class, 'to_location_id'); }
}
