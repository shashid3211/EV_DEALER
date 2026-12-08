<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceEstimateCatalogueItem extends Model
{
    protected $fillable = [
        'name', 'code', 'item_type', 'description', 'default_unit_rate', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'default_unit_rate' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }
}
