<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupportTicketEvent extends Model
{
    protected $fillable = [
        'support_ticket_id', 'event_type', 'from_status', 'to_status',
        'description', 'performed_by', 'occurred_at',
    ];
    protected function casts(): array { return ['occurred_at' => 'datetime']; }
    public function ticket(): BelongsTo { return $this->belongsTo(SupportTicket::class, 'support_ticket_id'); }
}
