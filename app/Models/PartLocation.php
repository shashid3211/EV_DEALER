<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PartLocation extends Model
{
    protected $fillable = ['name', 'code', 'location_type', 'address', 'is_active'];
    protected function casts(): array { return ['is_active' => 'boolean']; }
    public function bins(): HasMany { return $this->hasMany(PartBin::class); }
}
