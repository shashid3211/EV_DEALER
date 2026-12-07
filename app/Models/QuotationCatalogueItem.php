<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuotationCatalogueItem extends Model
{
    protected $fillable = [
        'name', 'code', 'description', 'default_unit_price',
        'default_tax_rate', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'default_unit_price' => 'decimal:2',
            'default_tax_rate' => 'decimal:3',
            'is_active' => 'boolean',
        ];
    }
}
