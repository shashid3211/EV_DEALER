<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PdiTemplate extends Model
{
    protected $fillable = ['name', 'brand_id', 'vehicle_model_id', 'is_active', 'version'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'version' => 'integer'];
    }

    public function brand(): BelongsTo\n    {\n        return $this->belongsTo(Brand::class);\n    }\n\n    public function vehicleModel(): BelongsTo\n    {\n        return $this->belongsTo(VehicleModel::class, 'vehicle_model_id');\n    }\n\n    public function items(): HasMany
    {
        return $this->hasMany(PdiTemplateItem::class)->orderBy('sort_order');
    }
}
