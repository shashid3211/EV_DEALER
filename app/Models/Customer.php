<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = [
        'customer_code', 'customer_type', 'first_name', 'last_name',
        'business_name', 'phone', 'alternate_phone', 'email',
        'date_of_birth', 'gstin', 'pan_number', 'notes', 'is_active',
    ];

    protected function casts(): array
    {
        return ['date_of_birth' => 'date', 'is_active' => 'boolean'];
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(CustomerAddress::class);
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class, 'current_customer_id');
    }
}
