<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartStockCount extends Model
{
    protected $fillable = ['count_number', 'part_location_id', 'status', 'counted_by', 'approved_by', 'counted_at', 'approved_at', 'notes'];
    protected function casts(): array { return ['counted_at' => 'datetime', 'approved_at' => 'datetime']; }
    public function lines(): HasMany { return $this->hasMany(PartStockCountLine::class); }
    public function location(): BelongsTo { return $this->belongsTo(PartLocation::class, 'part_location_id'); }
    public function countedBy(): BelongsTo { return $this->belongsTo(User::class, 'counted_by'); }
    public function approvedBy(): BelongsTo { return $this->belongsTo(User::class, 'approved_by'); }
}
