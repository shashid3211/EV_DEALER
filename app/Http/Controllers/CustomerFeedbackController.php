<?php
namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerFeedback;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerFeedbackController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('customers.feedback.view'), 403);
        return Inertia::render('Customers/Feedback/Index', [
            'feedback' => CustomerFeedback::with(['customer', 'ticket'])
                ->when($request->filled('category'), fn ($q) => $q->where('category', $request->string('category')))
                ->when($request->filled('follow_up_status'), fn ($q) => $q->where('follow_up_status', $request->string('follow_up_status')))
                ->latest()->paginate(30)->withQueryString(),
            'customers' => Customer::query()->orderBy('first_name')->orderBy('last_name')->get(['id','first_name','last_name','business_name','phone']),
            'filters' => $request->only(['category','follow_up_status']),
        ]);
    }

    public function store(Request $request, AuditLogger $audit)
    {
        abort_unless($request->user()->can('customers.feedback.create'), 403);
        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'vehicle_id' => ['nullable', 'exists:vehicles,id'],
            'service_job_card_id' => ['nullable', 'exists:service_job_cards,id'],
            'support_ticket_id' => ['nullable', 'exists:support_tickets,id'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'category' => ['required', 'in:sales,delivery,service,parts,warranty,support,overall'],
            'comments' => ['nullable', 'string', 'max:3000'],
            'follow_up_required' => ['sometimes', 'boolean'],
        ]);
        if (! empty($data['support_ticket_id'])) {
            abort_unless(\App\Models\SupportTicket::whereKey($data['support_ticket_id'])->where('current_customer_id', $data['customer_id'])->exists(), 422,
                'The selected support ticket does not belong to this customer.');
        }
        if (! empty($data['vehicle_id'])) {
            abort_unless(\App\Models\Vehicle::whereKey($data['vehicle_id'])->where('current_customer_id', $data['customer_id'])->exists(), 422,
                'The selected vehicle does not belong to this customer.');
        }
        if (! empty($data['service_job_card_id'])) {
            $jobCard = \App\Models\ServiceJobCard::query()->findOrFail($data['service_job_card_id']);
            abort_unless((int) $jobCard->customer_id === (int) $data['customer_id'], 422,
                'The selected service job card does not belong to this customer.');
            if (! empty($data['vehicle_id'])) {
                abort_unless((int) $jobCard->vehicle_id === (int) $data['vehicle_id'], 422,
                    'The selected service job card belongs to a different vehicle.');
            }
        }
        $feedback = CustomerFeedback::create([
            ...$data, 'follow_up_required' => (bool) ($data['follow_up_required'] ?? false),
            'follow_up_status' => ($data['follow_up_required'] ?? false) ? 'pending' : 'not_required',
        ]);
        $audit->record('customer.feedback_created', $feedback, [], $feedback->toArray());
        return back()->with('success', 'Customer feedback recorded.');
    }

    public function review(Request $request, CustomerFeedback $feedback, AuditLogger $audit)
    {
        abort_unless($request->user()->can('customers.feedback.review'), 403);
        $data = $request->validate(['follow_up_status' => ['required', 'in:pending,in_progress,completed,not_required']]);
        $before = ['follow_up_status' => $feedback->follow_up_status];
        $feedback->update([
            'follow_up_status' => $data['follow_up_status'],
            'reviewed_by' => $request->user()->id, 'reviewed_at' => now(),
        ]);
        $audit->record('customer.feedback_reviewed', $feedback, $before, ['follow_up_status' => $feedback->follow_up_status]);
        return back()->with('success', 'Feedback follow-up updated.');
    }
}
