<?php
namespace App\Http\Controllers;

use App\Models\SupportTicket;
use App\Models\Customer;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\SupportTicketEvent;
use App\Models\SupportTicketMessage;
use App\Services\AuditLogger;
use App\Services\CustomerNotificationService;
use App\Services\DocumentNumberService;
use App\Services\SupportTicketWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class SupportTicketController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('support.tickets.view'), 403);
        return Inertia::render('Support/Tickets/Index', [
            'tickets' => SupportTicket::with(['customer', 'vehicle', 'assignee'])
                ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
                ->when($request->filled('priority'), fn ($q) => $q->where('priority', $request->string('priority')))
                ->when($request->filled('search'), function ($q) use ($request) {
                    $term = trim((string) $request->input('search'));
                    $q->where(fn ($inner) => $inner->where('ticket_number', 'like', "%{$term}%")
                        ->orWhere('subject', 'like', "%{$term}%")
                        ->orWhereHas('customer', fn ($customer) => $customer
                            ->where('first_name', 'like', "%{$term}%")
                            ->orWhere('last_name', 'like', "%{$term}%")
                            ->orWhere('phone', 'like', "%{$term}%")));
                })->latest()->paginate(25)->withQueryString(),
            'customers' => Customer::query()->orderBy('first_name')->orderBy('last_name')->get(['id','first_name','last_name','business_name','phone']),
            'users' => User::query()->orderBy('name')->get(['id','name']),
            'filters' => $request->only(['status','priority','search']),
        ]);
    }

    public function store(Request $request, DocumentNumberService $numbers, AuditLogger $audit, CustomerNotificationService $notifications)
    {
        abort_unless($request->user()->can('support.tickets.create'), 403);
        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'vehicle_id' => ['nullable', 'exists:vehicles,id'],
            'service_job_card_id' => ['nullable', 'exists:service_job_cards,id'],
            'subject' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'max:5000'],
            'category' => ['required', 'in:sales,delivery,service,warranty,battery,parts,complaint,other'],
            'priority' => ['required', 'in:low,normal,high,urgent'],
            'source' => ['required', 'in:walk_in,phone,email,website,whatsapp,other'],
            'assigned_to' => ['nullable', 'exists:users,id'],
        ]);
        if (! empty($data['vehicle_id'])) {
            abort_unless(Vehicle::whereKey($data['vehicle_id'])
                ->where('current_customer_id', $data['customer_id'])->exists(), 422,
                'The selected vehicle does not belong to this customer.');
        }
        $ticket = DB::transaction(function () use ($request, $data, $numbers, $audit) {
            $ticket = SupportTicket::create([
                ...$data, 'ticket_number' => $numbers->next('support_ticket', 'TKT-'),
                'status' => 'open', 'opened_at' => now(), 'created_by' => $request->user()->id,
            ]);
            SupportTicketEvent::create([
                'support_ticket_id' => $ticket->id, 'event_type' => 'created',
                'to_status' => 'open', 'performed_by' => $request->user()->id, 'occurred_at' => now(),
            ]);
            $audit->record('support_ticket.created', $ticket, [], $ticket->toArray());
            return $ticket;
        });
        $customer = $ticket->customer;
        $notifications->queueForEnabledChannels($ticket->customer_id, 'support_ticket_created', [
            'customer_name' => trim(($customer?->first_name ?? '').' '.($customer?->last_name ?? '')) ?: ($customer?->business_name ?? 'Customer'),
            'ticket_number' => $ticket->ticket_number,
            'subject' => $ticket->subject,
            'showroom_name' => config('app.name', 'EV Dealership'),
        ], 'support-ticket-created:'.$ticket->id);
        return back()->with('success', "Support ticket {$ticket->ticket_number} created.");
    }

    public function show(Request $request, SupportTicket $ticket): Response
    {
        abort_unless($request->user()->can('support.tickets.view'), 403);
        return Inertia::render('Support/Tickets/Show', [
            'ticket' => $ticket->load(['customer', 'vehicle', 'assignee', 'messages', 'events']),
            'users' => User::query()->orderBy('name')->get(['id','name']),
        ]);
    }

    public function assign(Request $request, SupportTicket $ticket, AuditLogger $audit)
    {
        abort_unless($request->user()->can('support.tickets.assign'), 403);
        $data = $request->validate(['assigned_to' => ['required', 'exists:users,id']]);
        $before = ['assigned_to' => $ticket->assigned_to];
        $ticket->update(['assigned_to' => $data['assigned_to']]);
        $audit->record('support_ticket.assigned', $ticket, $before, ['assigned_to' => $ticket->assigned_to]);
        return back()->with('success', 'Ticket assigned.');
    }

    public function message(Request $request, SupportTicket $ticket, AuditLogger $audit)
    {
        abort_unless($request->user()->can('support.tickets.reply'), 403);
        $data = $request->validate([
            'message' => ['required', 'string', 'max:10000'],
            'is_internal' => ['sometimes', 'boolean'],
        ]);
        $internal = (bool) ($data['is_internal'] ?? false);
        abort_if($internal && ! $request->user()->can('support.tickets.internal-note'), 403);
        $message = $ticket->messages()->create([
            'sender_type' => 'user', 'sender_id' => $request->user()->id,
            'message' => $data['message'], 'is_internal' => $internal, 'channel' => 'portal',
        ]);
        if (! $ticket->first_response_at && ! $internal) $ticket->update(['first_response_at' => now()]);
        $audit->record('support_ticket.message_added', $message, [], [
            'support_ticket_id' => $ticket->id, 'is_internal' => $internal,
        ]);
        return back()->with('success', 'Ticket response added.');
    }

    public function transition(Request $request, SupportTicket $ticket, SupportTicketWorkflow $workflow, AuditLogger $audit, CustomerNotificationService $notifications)
    {
        abort_unless($request->user()->can('support.tickets.manage'), 403);
        $data = $request->validate([
            'status' => ['required', 'in:open,in_progress,waiting_customer,waiting_oem,resolved,closed'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);
        $before = ['status' => $ticket->status];
        $updated = $workflow->transition($ticket, $data['status'], $request->user()->id, $data['description'] ?? null);
        $audit->record('support_ticket.status_changed', $updated, $before, ['status' => $updated->status]);
        $customer = $updated->customer;
        $transitionEventId = SupportTicketEvent::where('support_ticket_id', $updated->id)->latest('id')->value('id');
        $notifications->queueForEnabledChannels($updated->customer_id, 'support_ticket_status', [
            'customer_name' => trim(($customer?->first_name ?? '').' '.($customer?->last_name ?? '')) ?: ($customer?->business_name ?? 'Customer'),
            'ticket_number' => $updated->ticket_number,
            'status' => str_replace('_', ' ', $updated->status),
            'message' => $data['description'] ?? '',
            'showroom_name' => config('app.name', 'EV Dealership'),
        ], 'support-ticket-status:'.$updated->id.':'.$transitionEventId);
        return back()->with('success', 'Ticket status updated.');
    }
}
