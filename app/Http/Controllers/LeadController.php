<?php

namespace App\Http\Controllers;

use App\Enums\LeadStatus;
use App\Http\Requests\StoreLeadActivityRequest;
use App\Http\Requests\StoreLeadRequest;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Customer;
use App\Models\VehicleVariant;
use App\Services\AuditLogger;
use App\Services\DocumentNumberService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class LeadController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('leads.view'), 403);

        $leads = Lead::query()
            ->with(['customer', 'assignedUser', 'interestedVariant.vehicleModel.brand'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $term = '%'.$request->string('search')->trim().'%';
                $query->where('lead_number', 'like', $term)
                    ->orWhereHas('customer', fn ($q) => $q
                        ->where('first_name', 'like', $term)
                        ->orWhere('last_name', 'like', $term)
                        ->orWhere('phone', 'like', $term)
                        ->orWhere('business_name', 'like', $term));
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('assigned_to'), fn ($q) => $q->where('assigned_to', $request->integer('assigned_to')))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('CRM/Leads/Index', [
            'leads' => $leads,
            'filters' => $request->only('search', 'status', 'assigned_to'),
            'statuses' => collect(LeadStatus::cases())->map(fn ($status) => [
                'value' => $status->value,
                'label' => str($status->value)->replace('_', ' ')->title()->toString(),
            ]),
            'customers' => Customer::query()->where('is_active', true)->orderBy('first_name')->get(['id', 'first_name', 'last_name', 'business_name', 'phone']),
            'variants' => VehicleVariant::query()->with('vehicleModel.brand')->where('is_active', true)->orderBy('name')->get(['id', 'vehicle_model_id', 'name', 'code']),
        ]);
    }

    public function store(
        StoreLeadRequest $request,
        DocumentNumberService $numbers,
        AuditLogger $audit,
    ): RedirectResponse {
        $lead = DB::transaction(function () use ($request, $numbers, $audit) {
            $lead = Lead::create($request->validated() + [
                'lead_number' => $numbers->next('lead', 'LED-'),
                'status' => LeadStatus::NEW,
            ]);

            $lead->activities()->create([
                'user_id' => $request->user()->id,
                'activity_type' => 'note',
                'subject' => 'Lead created',
                'description' => 'Lead captured in CRM.',
                'completed_at' => now(),
            ]);

            $audit->record('lead.created', $lead, [], $lead->toArray());

            return $lead;
        });

        return to_route('leads.show', $lead)->with('success', 'Lead created.');
    }

    public function show(Request $request, Lead $lead): Response
    {
        abort_unless($request->user()->can('leads.view'), 403);

        $lead->load([
            'customer.addresses',
            'assignedUser',
            'interestedVariant.vehicleModel.brand',
            'activities.user',
            'testRides.vehicle.variant.vehicleModel.brand',
        ]);

        return Inertia::render('CRM/Leads/Show', ['lead' => $lead]);
    }

    public function updateStatus(Request $request, Lead $lead, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()->can('leads.update'), 403);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_column(LeadStatus::cases(), 'value'))],
            'lost_reason' => ['required_if:status,lost', 'nullable', 'string', 'max:180'],
        ]);

        $old = $lead->only(['status', 'lost_reason']);
        $lead->update([
            'status' => $data['status'],
            'lost_reason' => $data['lost_reason'] ?? null,
        ]);

        $lead->activities()->create([
            'user_id' => $request->user()->id,
            'activity_type' => 'note',
            'subject' => 'Lead status changed',
            'description' => "Status changed from {$old['status']} to {$lead->status->value}.",
            'completed_at' => now(),
        ]);

        $audit->record('lead.status_changed', $lead, $old, $lead->only(['status', 'lost_reason']));

        return back()->with('success', 'Lead status updated.');
    }

    public function assign(Request $request, Lead $lead, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()->can('leads.assign'), 403);
        $data = $request->validate(['assigned_to' => ['required', 'integer', 'exists:users,id']]);

        $old = $lead->only(['assigned_to']);
        $lead->update(['assigned_to' => $data['assigned_to']]);
        $audit->record('lead.assigned', $lead, $old, $lead->only(['assigned_to']));

        return back()->with('success', 'Lead assigned.');
    }

    public function addActivity(
        StoreLeadActivityRequest $request,
        Lead $lead,
        AuditLogger $audit,
    ): RedirectResponse {
        $activity = $lead->activities()->create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
        ]);

        $audit->record('lead.activity.created', $activity, [], $activity->toArray());

        return back()->with('success', 'CRM activity recorded.');
    }

    public function completeActivity(Request $request, Lead $lead, LeadActivity $activity): RedirectResponse
    {
        abort_unless($request->user()->can('leads.update'), 403);
        abort_unless($activity->lead_id === $lead->id, 404);

        $data = $request->validate([
            'outcome' => ['nullable', 'string', 'max:500'],
        ]);

        abort_if($activity->completed_at !== null, 422, 'This activity is already completed.');

        $activity->update([
            'completed_at' => now(),
            'outcome' => $data['outcome'] ?? null,
        ]);

        return back()->with('success', 'Follow-up marked complete.');
    }
}
