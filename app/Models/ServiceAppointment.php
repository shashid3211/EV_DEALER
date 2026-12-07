<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceAppointment extends Model
{
    protected $fillable = [
        'appointment_number', 'customer_id', 'vehicle_id', 'scheduled_at',
        'complaint_summary', 'status', 'source', 'created_by', 'checked_in_at',
    ];

    protected function casts(): array
    {
        return ['scheduled_at' => 'datetime', 'checked_in_at' => 'datetime'];
    }

    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function vehicle(): BelongsTo { return $this->belongsTo(Vehicle::class); }
}
