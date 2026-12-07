<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartCompatibility extends Model
{
    protected $fillable = ['spare_part_id', 'brand_id', 'vehicle_model_id', 'variant_id', 'notes'];
    public function sparePart(): BelongsTo { return $this->belongsTo(SparePart::class); }
    public function brand(): BelongsTo { return $this->belongsTo(Brand::class); }
    public function vehicleModel(): BelongsTo { return $this->belongsTo(VehicleModel::class); }
    public function variant(): BelongsTo { return $this->belongsTo(VehicleVariant::class, 'variant_id'); }
}
