<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerFeedback extends Model
{
    protected $fillable = [
        'customer_id', 'vehicle_id', 'service_job_card_id', 'support_ticket_id',
        'rating', 'category', 'comments', 'follow_up_required', 'follow_up_status',
        'reviewed_by', 'reviewed_at',
    ];
    protected function casts(): array
    {
        return ['follow_up_required' => 'boolean', 'reviewed_at' => 'datetime'];
    }
    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function ticket(): BelongsTo { return $this->belongsTo(SupportTicket::class, 'support_ticket_id'); }
}
