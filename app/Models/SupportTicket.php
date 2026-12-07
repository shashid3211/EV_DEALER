<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupportTicket extends Model
{
    protected $fillable = [
        'ticket_number', 'customer_id', 'vehicle_id', 'service_job_card_id',
        'subject', 'description', 'category', 'priority', 'status',
        'assigned_to', 'opened_at', 'first_response_at', 'resolved_at', 'closed_at',
        'source', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'opened_at' => 'datetime', 'first_response_at' => 'datetime',
            'resolved_at' => 'datetime', 'closed_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function vehicle(): BelongsTo { return $this->belongsTo(Vehicle::class); }
    public function jobCard(): BelongsTo { return $this->belongsTo(ServiceJobCard::class, 'service_job_card_id'); }
    public function assignee(): BelongsTo { return $this->belongsTo(User::class, 'assigned_to'); }
    public function messages(): HasMany { return $this->hasMany(SupportTicketMessage::class); }
    public function events(): HasMany { return $this->hasMany(SupportTicketEvent::class); }
}
