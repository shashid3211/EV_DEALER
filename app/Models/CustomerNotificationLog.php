<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerNotificationLog extends Model
{
    protected $fillable = [
        'retry_of_notification_id',
        'customer_id', 'notification_template_id', 'channel', 'recipient',
        'subject', 'body', 'status', 'provider', 'provider_reference',
        'failure_reason', 'scheduled_at', 'sent_at', 'delivered_at', 'read_at', 'metadata',
        'idempotency_key', 'attempts', 'max_attempts', 'last_attempt_at',
        'next_attempt_at', 'processing_started_at',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime', 'sent_at' => 'datetime',
            'delivered_at' => 'datetime', 'read_at' => 'datetime',
            'last_attempt_at' => 'datetime', 'next_attempt_at' => 'datetime',
            'processing_started_at' => 'datetime', 'metadata' => 'array',
        ];
    }

    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function template(): BelongsTo { return $this->belongsTo(NotificationTemplate::class, 'notification_template_id'); }
    public function retryOf(): BelongsTo { return $this->belongsTo(self::class, 'retry_of_notification_id'); }
    public function retries(): HasMany { return $this->hasMany(self::class, 'retry_of_notification_id'); }
}
