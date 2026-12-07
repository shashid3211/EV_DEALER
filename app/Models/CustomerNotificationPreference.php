<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerNotificationPreference extends Model
{
    protected $fillable = [
        'customer_id', 'channel', 'recipient', 'is_enabled',
        'consented_at', 'consent_source', 'revoked_at', 'updated_by',
    ];

    protected function casts(): array
    {
        return ['is_enabled' => 'boolean', 'consented_at' => 'datetime', 'revoked_at' => 'datetime'];
    }

    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
}
