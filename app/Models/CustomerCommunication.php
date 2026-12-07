<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerCommunication extends Model
{
    protected $fillable = [
        'customer_id', 'vehicle_id', 'service_job_card_id', 'direction',
        'channel', 'subject', 'body', 'external_reference', 'occurred_at',
        'recorded_by', 'metadata',
    ];
    protected function casts(): array
    {
        return ['occurred_at' => 'datetime', 'metadata' => 'array'];
    }
    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function vehicle(): BelongsTo { return $this->belongsTo(Vehicle::class); }
}
