<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerNotificationPreference;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerNotificationPreferenceController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('notifications.preferences.view'), 403);
        return Inertia::render('Notifications/Preferences/Index', [
            'preferences' => CustomerNotificationPreference::with('customer')
                ->when($request->filled('channel'), fn ($q) => $q->where('channel', $request->string('channel')))
                ->when($request->filled('search'), fn ($q) => $q->whereHas('customer', fn ($c) => $c
                    ->where('phone', 'like', '%'.$request->input('search').'%')
                    ->orWhere('email', 'like', '%'.$request->input('search').'%')
                    ->orWhere('first_name', 'like', '%'.$request->input('search').'%')
                    ->orWhere('last_name', 'like', '%'.$request->input('search').'%')))
                ->latest()->paginate(30)->withQueryString(),
            'customers' => Customer::query()->orderBy('first_name')->orderBy('last_name')
                ->get(['id', 'first_name', 'last_name', 'business_name', 'phone', 'email']),
            'filters' => $request->only(['channel', 'search']),
        ]);
    }

    public function store(Request $request, AuditLogger $audit)
    {
        abort_unless($request->user()->can('notifications.preferences.manage'), 403);
        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'channel' => ['required', 'in:email,sms,whatsapp'],
'recipient' => ['nullable', 'string', 'max:255'],
            'is_enabled' => ['required', 'boolean'],
            'consent_source' => ['nullable', 'string', 'max:80'],
        ]);

        if ($data['is_enabled'] && blank($data['consent_source'])) {
            return back()->withErrors(['consent_source' => 'Record how the customer provided consent before enabling this channel.']);
        }
        if ($data['is_enabled']) {
            $customer = Customer::findOrFail($data['customer_id']);
            $destination = $data['recipient'] ?: ($data['channel'] === 'email' ? $customer->email : $customer->phone);
            $valid = $data['channel'] === 'email'
                ? filter_var($destination, FILTER_VALIDATE_EMAIL) !== false
                : (bool) preg_match('/^\\+?[0-9]{10,15}$/', (string) $destination);
            if (! $valid) {
                return back()->withErrors(['recipient' => 'Provide a valid email address or phone number for this channel.']);
            }
        }

        $preference = CustomerNotificationPreference::firstOrNew([
            'customer_id' => $data['customer_id'],
            'channel' => $data['channel'],
        ]);
        $before = [
            'is_enabled' => $preference->is_enabled,
            'consented_at' => $preference->consented_at,
            'revoked_at' => $preference->revoked_at,
            'consent_source' => $preference->consent_source,
        ];
        $preference->fill([
            'recipient' => $data['recipient'] ?: null,
            'is_enabled' => $data['is_enabled'],
            'consent_source' => $data['is_enabled'] ? $data['consent_source'] : $preference->consent_source,
            'consented_at' => $data['is_enabled'] ? now() : $preference->consented_at,
            'revoked_at' => $data['is_enabled'] ? null : now(),
            'updated_by' => $request->user()->id,
        ])->save();
        $audit->record('notification_preference.updated', $preference, $before, [
            'is_enabled' => $preference->is_enabled,
            'consented_at' => $preference->consented_at,
            'revoked_at' => $preference->revoked_at,
            'consent_source' => $preference->consent_source,
        ]);
        return back()->with('success', 'Customer notification preference saved.');
    }
}
