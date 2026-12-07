<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehiclePdiResult extends Model
{
    protected $fillable = [
        'vehicle_pdi_id', 'pdi_template_item_id', 'result',
        'observed_value', 'remarks', 'corrective_action', 'checked_by', 'checked_at',
    ];

    protected function casts(): array
    {
        return ['checked_at' => 'datetime'];
    }

    public function pdi(): BelongsTo { return $this->belongsTo(VehiclePdi::class, 'vehicle_pdi_id'); }
    public function templateItem(): BelongsTo { return $this->belongsTo(PdiTemplateItem::class, 'pdi_template_item_id'); }
}
