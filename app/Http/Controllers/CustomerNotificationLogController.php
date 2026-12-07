<?php

namespace App\Http\Controllers;

use App\Jobs\DeliverCustomerNotification;
use App\Models\CustomerNotificationLog;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerNotificationLogController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('notifications.logs.view'), 403);
        return Inertia::render('Notifications/Logs/Index', [
            'logs' => CustomerNotificationLog::with(['customer', 'template'])
                ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
                ->when($request->filled('channel'), fn ($q) => $q->where('channel', $request->string('channel')))
                ->latest()->paginate(40)->withQueryString(),
            'filters' => $request->only(['status', 'channel']),
        ]);
    }

    public function retry(Request $request, CustomerNotificationLog $notification, AuditLogger $audit)
    {
        abort_unless($request->user()->can('notifications.logs.retry'), 403);
        abort_unless($notification->status === 'failed', 422, 'Only failed notifications can be retried.');
        $before = ['status' => $notification->status, 'attempts' => $notification->attempts];
        $notification->update([
            'status' => 'queued', 'attempts' => 0, 'failure_reason' => null,
            'next_attempt_at' => null, 'processing_started_at' => null,
            'max_attempts' => (int) config('customer-notifications.retry.max_attempts', 4),
        ]);
        DeliverCustomerNotification::dispatch($notification->id)->afterCommit();
        $audit->record('notification.retry_requested', $notification, $before, ['status' => 'queued']);
        return back()->with('success', 'Notification queued for retry.');
    }

    public function cancel(Request $request, CustomerNotificationLog $notification, AuditLogger $audit)
    {
        abort_unless($request->user()->can('notifications.logs.cancel'), 403);
        abort_unless($notification->status === 'queued', 422, 'Only queued notifications can be cancelled.');
        $notification->update(['status' => 'cancelled', 'next_attempt_at' => null]);
        $audit->record('notification.cancelled', $notification, ['status' => 'queued'], ['status' => 'cancelled']);
        return back()->with('success', 'Queued notification cancelled.');
    }
}
