<?php
namespace App\Services;

use App\Models\SupportTicket;
use App\Models\SupportTicketEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupportTicketWorkflow
{
    public function transition(SupportTicket $ticket, string $to, int $userId, ?string $description = null): SupportTicket
    {
        $allowed = [
            'open' => ['in_progress', 'closed'],
            'in_progress' => ['waiting_customer', 'waiting_oem', 'resolved', 'closed'],
            'waiting_customer' => ['in_progress', 'resolved', 'closed'],
            'waiting_oem' => ['in_progress', 'resolved', 'closed'],
            'resolved' => ['in_progress', 'closed'],
            'closed' => [],
        ];

        return DB::transaction(function () use ($ticket, $to, $userId, $description, $allowed) {
            $locked = SupportTicket::lockForUpdate()->findOrFail($ticket->id);
            $from = $locked->status;
            if (! in_array($to, $allowed[$from] ?? [], true)) {
                throw ValidationException::withMessages(['status' => "Transition from {$from} to {$to} is not allowed."]);
            }
            $updates = ['status' => $to];
            if ($to === 'resolved') $updates['resolved_at'] = now();
            if ($to === 'closed') $updates['closed_at'] = now();
            if ($from === 'resolved' && $to === 'in_progress') $updates['resolved_at'] = null;
            $locked->update($updates);
            SupportTicketEvent::create([
                'support_ticket_id' => $locked->id, 'event_type' => 'status_changed',
                'from_status' => $from, 'to_status' => $to,
                'description' => $description, 'performed_by' => $userId,
                'occurred_at' => now(),
            ]);
            return $locked->refresh();
        });
    }
}
