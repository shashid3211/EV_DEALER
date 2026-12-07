<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceCategory extends Model
{
    protected $fillable = ['name', 'code', 'description', 'default_labour_rate', 'is_active'];

    protected function casts(): array
    {
        return ['default_labour_rate' => 'decimal:2', 'is_active' => 'boolean'];
    }
}
