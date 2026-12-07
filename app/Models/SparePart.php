<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SparePart extends Model
{
    protected $fillable = [
        'sku', 'barcode', 'name', 'description', 'category', 'unit_of_measure',
        'available_quantity', 'average_cost', 'reorder_level', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'available_quantity' => 'decimal:3',
            'average_cost' => 'decimal:2',
            'reorder_level' => 'decimal:3',
            'is_active' => 'boolean',
        ];
    }

    public function stockBalances(): HasMany
    {
        return $this->hasMany(PartStockBalance::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(PartStockMovement::class);
    }

    public function compatibilities(): HasMany
    {
        return $this->hasMany(PartCompatibility::class);
    }
}
