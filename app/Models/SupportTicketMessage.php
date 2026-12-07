<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupportTicketMessage extends Model
{
    protected $fillable = [
        'support_ticket_id', 'sender_type', 'sender_id', 'message',
        'is_internal', 'channel', 'attachment_disk', 'attachment_path',
    ];
    protected function casts(): array { return ['is_internal' => 'boolean']; }
    public function ticket(): BelongsTo { return $this->belongsTo(SupportTicket::class, 'support_ticket_id'); }
}
