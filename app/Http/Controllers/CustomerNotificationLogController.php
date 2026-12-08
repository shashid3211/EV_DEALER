<?php

namespace App\Http\Controllers;

use App\Jobs\DeliverCustomerNotification;
use App\Models\CustomerNotificationLog;
use App\Models\CustomerNotificationPreference;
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
            abort_if(is_array(data_get($source->metadata ?? [], 'document')), 422,
                'Document retries are disabled because the stored PDF may be outdated. Generate and send a fresh PDF from the quotation or invoice.');

            $preference = CustomerNotificationPreference::query()
                ->where('customer_id', $source->customer_id)
                ->where('channel', $source->channel)
                ->first();
            $customer = $source->customer;
            abort_unless($preference && $preference->is_enabled && $preference->consented_at && ! $preference->revoked_at,
                422, 'The customer does not have active consent for this notification channel.');
            $currentRecipient = $preference->recipient ?: match ($source->channel) {
                'email' => $customer?->email,
                'sms', 'whatsapp' => $customer?->phone,
                default => null,
            };
            abort_unless(is_string($currentRecipient) && trim($currentRecipient) !== '', 422,
                'The customer has no current destination for this notification channel.');
            abort_unless($source->channel !== 'email' || filter_var($currentRecipient, FILTER_VALIDATE_EMAIL),
                422, 'The customer email destination is invalid.');
            abort_unless($source->channel === 'email' || preg_match('/^\+?[0-9]{10,15}$/', $currentRecipient),
                422, 'The customer phone destination is invalid.');
            abort_if($source->retries()->whereIn('status', ['queued', 'processing', 'sent', 'delivered', 'read'])->exists(),
                422, 'This notification already has an active or successful retry.');

            $retry = CustomerNotificationLog::create([
                'retry_of_notification_id' => $source->id,
                'customer_id' => $source->customer_id,
                'notification_template_id' => $source->notification_template_id,
                'channel' => $source->channel,
                'recipient' => $currentRecipient,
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
