<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartBin extends Model
{
    protected $fillable = ['part_location_id', 'code', 'description', 'is_active'];
    protected function casts(): array { return ['is_active' => 'boolean']; }
    public function location(): BelongsTo { return $this->belongsTo(PartLocation::class, 'part_location_id'); }
}
