<?php

namespace App\Http\Controllers;

use App\Jobs\DeliverCustomerNotification;
use App\Models\CustomerNotificationLog;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class CustomerNotificationLogController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('notifications.logs.view'), 403);
        return Inertia::render('Notifications/Logs/Index', [
            'logs' => CustomerNotificationLog::with(['customer', 'template', 'retryOf'])
                ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
                ->when($request->filled('channel'), fn ($q) => $q->where('channel', $request->string('channel')))
                ->latest()->paginate(40)->withQueryString(),
            'filters' => $request->only(['status', 'channel']),
        ]);
    }

    public function retry(Request $request, CustomerNotificationLog $notification, AuditLogger $audit)
    {
        abort_unless($request->user()->can('notifications.logs.retry'), 403);

        DB::transaction(function () use ($notification, $audit) {
            $source = CustomerNotificationLog::query()->lockForUpdate()->findOrFail($notification->id);
            abort_unless($source->status === 'failed', 422, 'Only failed notifications can be retried.');
            abort_if($source->retries()->whereIn('status', ['queued', 'processing', 'sent', 'delivered', 'read'])->exists(),
                422, 'This notification already has an active or successful retry.');

            $retry = CustomerNotificationLog::create([
                'retry_of_notification_id' => $source->id,
                'customer_id' => $source->customer_id,
                'notification_template_id' => $source->notification_template_id,
                'channel' => $source->channel,
                'recipient' => $source->recipient,
                'subject' => $source->subject,
                'body' => $source->body,
                'status' => 'queued',
                'provider' => $source->provider,
                'provider_reference' => null,
                'failure_reason' => null,
                'scheduled_at' => now(),
                'sent_at' => null,
                'delivered_at' => null,
                'read_at' => null,
                'metadata' => $source->metadata ?? [],
                'idempotency_key' => hash('sha256', 'retry:'.$source->id.':'.Str::uuid()),
                'attempts' => 0,
                'max_attempts' => (int) config('customer-notifications.retry.max_attempts', 4),
                'last_attempt_at' => null,
                'next_attempt_at' => null,
                'processing_started_at' => null,
            ]);

            $audit->record('notification.retry_requested', $retry,
                ['source_notification_id' => $source->id, 'source_status' => 'failed'],
                ['notification_id' => $retry->id, 'retry_of_notification_id' => $source->id, 'status' => 'queued']);

            DeliverCustomerNotification::dispatch($retry->id)->afterCommit();
        });

        return back()->with('success', 'A new notification retry has been queued. The failed attempt remains in history.');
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
