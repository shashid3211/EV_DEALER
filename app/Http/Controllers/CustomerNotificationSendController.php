<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\NotificationTemplate;
use App\Services\AuditLogger;
use App\Services\CustomerNotificationService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerNotificationSendController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('notifications.send'), 403);
        return Inertia::render('Notifications/Compose/Index', [
            'customers' => Customer::query()->where('is_active', true)->orderBy('first_name')->orderBy('last_name')
                ->get(['id', 'first_name', 'last_name', 'business_name', 'phone', 'email']),
            'templates' => NotificationTemplate::query()->where('is_active', true)->orderBy('name')
                ->get(['id', 'code', 'name', 'channel', 'locale']),
        ]);
    }

    public function store(Request $request, CustomerNotificationService $notifications, AuditLogger $audit)
    {
        abort_unless($request->user()->can('notifications.send'), 403);
        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'template_code' => ['required', 'string', 'max:80'],
            'channel' => ['required', 'in:email,sms,whatsapp'],
            'locale' => ['nullable', 'string', 'max:12'],
            'variables' => ['nullable', 'array'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
        ]);

        $notification = $notifications->queue(
            (int) $data['customer_id'],
            $data['template_code'],
            $data['channel'],
            $data['variables'] ?? [],
            $data['idempotency_key'] ?? null,
            $data['locale'] ?? 'en',
        );
        $audit->record('notification.queued', $notification, [], [
            'customer_id' => $notification->customer_id,
            'channel' => $notification->channel,
            'template_id' => $notification->notification_template_id,
            'status' => $notification->status,
        ]);

        return back()->with('success', 'Notification accepted into the delivery queue.');
    }
}
