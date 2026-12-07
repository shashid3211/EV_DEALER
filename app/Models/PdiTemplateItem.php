<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PdiTemplateItem extends Model
{
    protected $fillable = [
        'pdi_template_id', 'section', 'inspection_point', 'instructions',
        'is_mandatory', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['is_mandatory' => 'boolean', 'sort_order' => 'integer'];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(PdiTemplate::class, 'pdi_template_id');
    }
}
