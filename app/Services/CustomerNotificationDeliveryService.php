<?php

namespace App\Services;

use App\Jobs\DeliverCustomerNotification;
use App\Models\CustomerNotificationLog;
use App\Models\CustomerNotificationPreference;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class CustomerNotificationDeliveryService
{
    public function __construct(
        private readonly CustomerNotificationProviderManager $providers,
        private readonly MetaWhatsAppWebhookService $whatsappWebhooks,
    ) {
    }

    public function deliver(int $logId): void
    {
        $log = DB::transaction(function () use ($logId) {
            $record = CustomerNotificationLog::query()->lockForUpdate()->findOrFail($logId);
            if (in_array($record->status, ['sent', 'cancelled'], true)) return null;
            if ($record->status === 'processing' && $record->processing_started_at?->gt(now()->subMinutes(5))) return null;
            if (! in_array($record->status, ['queued', 'processing'], true)) return null;
            if ($record->next_attempt_at && $record->next_attempt_at->isFuture()) {
                DeliverCustomerNotification::dispatch($record->id)->delay($record->next_attempt_at)->afterCommit();
                return null;
            }
            $record->update([
                'status' => 'processing', 'processing_started_at' => now(),
                'last_attempt_at' => now(), 'attempts' => $record->attempts + 1,
            ]);
            return $record->fresh();
        });

        if (! $log) return;

        $preference = CustomerNotificationPreference::query()
            ->where('customer_id', $log->customer_id)->where('channel', $log->channel)->first();
        $customer = $log->customer;
        $currentRecipient = $preference?->recipient ?: match ($log->channel) {
            'email' => $customer?->email,
            'sms', 'whatsapp' => $customer?->phone,
            default => null,
        };
        if (! $preference || ! $preference->is_enabled || ! $preference->consented_at
            || $preference->revoked_at || ! $currentRecipient
            || ! hash_equals((string) $log->recipient, (string) $currentRecipient)) {
            $log->update([
                'status' => 'cancelled',
                'failure_reason' => 'Consent was revoked or the destination changed before delivery.',
                'processing_started_at' => null,
            ]);
            return;
        }

        try {
            $result = $this->providers->driver($log->channel)->send($log);
            $providerReference = $result['reference'] ?? null;
            DB::transaction(function () use ($log, $result, $providerReference) {
                $current = CustomerNotificationLog::query()->lockForUpdate()->findOrFail($log->id);
                if ($current->status === 'sent') return;
                $current->update([
                    'status' => 'sent', 'sent_at' => now(),
                    'provider_reference' => $providerReference, 'failure_reason' => null,
                    'processing_started_at' => null, 'next_attempt_at' => null,
                    'metadata' => array_merge($current->metadata ?? [], $result['metadata'] ?? []),
                ]);
            });

            // Reconcile webhook events that arrived before the provider ID was persisted.
            if ($log->channel === 'whatsapp' && is_string($providerReference) && $providerReference !== '') {
                $this->whatsappWebhooks->reconcilePendingForMessage($providerReference);
            }
        } catch (Throwable $exception) {
            $this->recordFailure($log, $exception);
        }
    }

    private function recordFailure(CustomerNotificationLog $log, Throwable $exception): void
    {
        $delaySeconds = (int) config('customer-notifications.retry.delay_seconds', 120);
        $maxAttempts = (int) config('customer-notifications.retry.max_attempts', 4);
        $next = $log->attempts < $maxAttempts ? now()->addSeconds($delaySeconds * (2 ** max(0, $log->attempts - 1))) : null;
        DB::transaction(function () use ($log, $exception, $next) {
            $current = CustomerNotificationLog::query()->lockForUpdate()->findOrFail($log->id);
            $current->update([
                'status' => $next ? 'queued' : 'failed',
                'failure_reason' => Str::limit($exception->getMessage(), 2000),
                'processing_started_at' => null, 'next_attempt_at' => $next,
            ]);
        });
        if ($next) DeliverCustomerNotification::dispatch($log->id)->delay($next);
    }
}
