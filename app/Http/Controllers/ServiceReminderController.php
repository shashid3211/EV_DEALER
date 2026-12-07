<?php
namespace App\Http\Controllers;

use App\Models\ServiceReminder;
use App\Models\Customer;
use App\Models\Vehicle;
use Illuminate\Validation\Rule;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ServiceReminderController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('service.reminders.view'), 403);
        return Inertia::render('Service/Reminders/Index', [
            'reminders' => ServiceReminder::with(['customer', 'vehicle'])
                ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
                ->when($request->filled('search'), function ($q) use ($request) {
                    $term = trim((string) $request->input('search'));
                    $q->where(fn ($inner) => $inner->where('title', 'like', "%{$term}%")
                        ->orWhereHas('customer', fn ($customer) => $customer
                            ->where('first_name', 'like', "%{$term}%")
                            ->orWhere('last_name', 'like', "%{$term}%")
                            ->orWhere('phone', 'like', "%{$term}%")));
                })->orderByRaw('due_at is null')->orderBy('due_at')->paginate(30)->withQueryString(),
            'customers' => Customer::query()->orderBy('first_name')->orderBy('last_name')->get(['id','first_name','last_name','business_name','phone']),
            'vehicles' => Vehicle::with(['variant.vehicleModel.brand'])->orderBy('chassis_number')->get(['id','current_customer_id','chassis_number','vehicle_variant_id']),
            'filters' => $request->only(['status','search']),
        ]);
    }

    public function store(Request $request, AuditLogger $audit)
    {
        abort_unless($request->user()->can('service.reminders.manage'), 403);
        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'vehicle_id' => ['required', Rule::exists('vehicles','id')->where(fn ($query) => $query->where('current_customer_id', $request->input('customer_id')))],
            'service_job_card_id' => ['nullable', 'exists:service_job_cards,id'],
            'reminder_type' => ['required', 'in:first_service,periodic_service,battery_check,insurance,warranty_expiry,custom'],
            'title' => ['required', 'string', 'max:180'],
            'message' => ['required', 'string', 'max:2000'],
            'due_at' => ['nullable', 'date'],
            'due_odometer_km' => ['nullable', 'numeric', 'min:0'],
        ]);
        abort_if(empty($data['due_at']) && empty($data['due_odometer_km']), 422,
            'Provide a due date, due odometer or both.');
        $reminder = ServiceReminder::create([
            ...$data, 'status' => 'pending', 'created_by' => $request->user()->id,
        ]);
        $audit->record('service_reminder.created', $reminder, [], $reminder->toArray());
        return back()->with('success', 'Service reminder scheduled.');
    }

    public function complete(Request $request, ServiceReminder $reminder, AuditLogger $audit)
    {
        abort_unless($request->user()->can('service.reminders.manage'), 403);
        abort_unless($reminder->status === 'pending', 422);
        $before = ['status' => $reminder->status];
        $reminder->update(['status' => 'completed', 'completed_at' => now()]);
        $audit->record('service_reminder.completed', $reminder, $before, ['status' => 'completed']);
        return back()->with('success', 'Reminder completed.');
    }
}
