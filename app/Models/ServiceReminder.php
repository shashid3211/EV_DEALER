<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceReminder extends Model
{
    protected $fillable = [
        'customer_id', 'vehicle_id', 'service_job_card_id', 'reminder_type',
        'title', 'message', 'due_at', 'due_odometer_km', 'status',
        'last_notified_at', 'completed_at', 'created_by',
    ];
    protected function casts(): array
    {
        return [
            'due_at' => 'datetime', 'last_notified_at' => 'datetime',
            'completed_at' => 'datetime', 'due_odometer_km' => 'decimal:2',
        ];
    }
    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function vehicle(): BelongsTo { return $this->belongsTo(Vehicle::class); }
}
