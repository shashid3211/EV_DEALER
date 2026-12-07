<?php
namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerCommunication;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerCommunicationController extends Controller
{
    public function index(Request $request, Customer $customer): Response
    {
        abort_unless($request->user()->can('customers.communications.view'), 403);
        return Inertia::render('Customers/Communications/Index', [
            'customer' => $customer,
            'communications' => CustomerCommunication::where('customer_id', $customer->id)
                ->latest('occurred_at')->paginate(30),
        ]);
    }

    public function store(Request $request, Customer $customer, AuditLogger $audit)
    {
        abort_unless($request->user()->can('customers.communications.create'), 403);
        $data = $request->validate([
            'vehicle_id' => ['nullable', 'exists:vehicles,id'],
            'service_job_card_id' => ['nullable', 'exists:service_job_cards,id'],
            'direction' => ['required', 'in:inbound,outbound'],
            'channel' => ['required', 'in:walk_in,phone,email,sms,whatsapp,website,other'],
            'subject' => ['nullable', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:10000'],
            'external_reference' => ['nullable', 'string', 'max:180'],
            'occurred_at' => ['required', 'date'],
            'metadata' => ['nullable', 'array'],
        ]);
        if (! empty($data['vehicle_id'])) {
            abort_unless(\App\Models\Vehicle::whereKey($data['vehicle_id'])
                ->where('current_customer_id', $customer->id)->exists(), 422,
                'The selected vehicle does not belong to this customer.');
        }
        if (! empty($data['service_job_card_id'])) {
            $jobCard = \App\Models\ServiceJobCard::query()->findOrFail($data['service_job_card_id']);
            abort_unless((int) $jobCard->customer_id === (int) $customer->id, 422,
                'The selected service job card does not belong to this customer.');
            if (! empty($data['vehicle_id'])) {
                abort_unless((int) $jobCard->vehicle_id === (int) $data['vehicle_id'], 422,
                    'The selected service job card belongs to a different vehicle.');
            }
        }
        $record = CustomerCommunication::create([
            ...$data, 'customer_id' => $customer->id, 'recorded_by' => $request->user()->id,
        ]);
        $audit->record('customer.communication_recorded', $record, [], $record->toArray());
        return back()->with('success', 'Customer communication recorded.');
    }
}
