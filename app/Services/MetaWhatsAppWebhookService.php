<?php

namespace App\Services;

use App\Models\CustomerNotificationLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class MetaWhatsAppWebhookService
{
    public function process(array $payload): void
    {
        foreach (($payload['entry'] ?? []) as $entry) {
            foreach (($entry['changes'] ?? []) as $change) {
                foreach (($change['value']['statuses'] ?? []) as $status) {
                    if (! is_array($status)) continue;
                    $messageId = $status['id'] ?? null;
                    $state = $status['status'] ?? null;
                    if (! is_string($messageId) || $messageId === ''
                        || ! in_array($state, ['sent', 'delivered', 'read', 'failed'], true)) continue;

                    $errors = array_slice(is_array($status['errors'] ?? null) ? $status['errors'] : [], 0, 3);
                    $eventKey = hash('sha256', implode('|', [
                        $messageId, $state, (string) ($status['timestamp'] ?? ''),
                        json_encode($errors, JSON_UNESCAPED_SLASHES) ?: '',
                    ]));

                    DB::transaction(function () use ($messageId, $state, $errors, $eventKey, $status) {
                        DB::table('customer_notification_webhook_events')->insertOrIgnore([
                            'provider' => 'meta_whatsapp', 'event_key' => $eventKey,
                            'message_id' => $messageId, 'status' => $state,
                            'payload' => json_encode([
                                'recipient_id' => $status['recipient_id'] ?? null,
                                'timestamp' => $status['timestamp'] ?? null, 'errors' => $errors,
                            ], JSON_UNESCAPED_SLASHES),
                            'processed_at' => null, 'created_at' => now(), 'updated_at' => now(),
                        ]);
                        // Retry even for duplicates: provider_reference may now exist.
                        $this->applyPendingEvent($eventKey);
                    });
                }
            }
        }
    }

    public function reconcilePendingForMessage(string $messageId): void
    {
        DB::transaction(function () use ($messageId) {
            $keys = DB::table('customer_notification_webhook_events')
                ->where('provider', 'meta_whatsapp')->where('message_id', $messageId)
                ->whereNull('processed_at')->orderBy('id')->lockForUpdate()->pluck('event_key');
            foreach ($keys as $key) $this->applyPendingEvent($key);
        });
    }

    private function applyPendingEvent(string $eventKey): void
    {
        $event = DB::table('customer_notification_webhook_events')
            ->where('event_key', $eventKey)->whereNull('processed_at')->lockForUpdate()->first();
        if (! $event) return;

        $notification = CustomerNotificationLog::query()->where('channel', 'whatsapp')
            ->where('provider_reference', $event->message_id)->lockForUpdate()->first();
        // Keep unmatched events pending until the delivery service saves the provider ID.
        if (! $notification) return;

        $payload = is_string($event->payload) ? json_decode($event->payload, true) : [];
        $payload = is_array($payload) ? $payload : [];
        $timestamp = isset($payload['timestamp']) && is_numeric($payload['timestamp'])
            ? Carbon::createFromTimestampUTC((int) $payload['timestamp']) : null;
        $state = $event->status;
        $current = $notification->status;
        $rank = ['sent' => 1, 'delivered' => 2, 'read' => 3];
        $ignore = in_array($current, ['read', 'failed'], true)
            || ($current === 'delivered' && in_array($state, ['sent', 'failed'], true))
            || (isset($rank[$current], $rank[$state]) && $rank[$state] < $rank[$current]);

        if ($ignore) {
            DB::table('customer_notification_webhook_events')->where('id', $event->id)
                ->update(['processed_at' => now(), 'updated_at' => now()]);
            return;
        }

        $updates = ['status' => $state];
        $eventTime = $timestamp ?? now();
        if ($state === 'sent' && ! $notification->sent_at) $updates['sent_at'] = $eventTime;
        if ($state === 'delivered') {
            $updates['delivered_at'] = $eventTime;
            if (! $notification->sent_at) $updates['sent_at'] = $eventTime;
        }
        if ($state === 'read') {
            $updates['read_at'] = $eventTime;
            if (! $notification->delivered_at) $updates['delivered_at'] = $eventTime;
            if (! $notification->sent_at) $updates['sent_at'] = $eventTime;
        }
        if ($state === 'failed') {
            $errors = is_array($payload['errors'] ?? null) ? $payload['errors'] : [];
            $updates['failure_reason'] = $this->failureReason($errors);
        } else {
            $updates['failure_reason'] = null;
        }
        $notification->update($updates);

        DB::table('customer_notification_webhook_events')->where('id', $event->id)
            ->update(['processed_at' => now(), 'updated_at' => now()]);
    }

    private function failureReason(array $errors): string
    {
        $first = $errors[0] ?? [];
        $code = isset($first['code']) ? 'Code '.(string) $first['code'].': ' : '';
        $message = is_string($first['title'] ?? null) ? $first['title']
            : (is_string($first['message'] ?? null) ? $first['message'] : 'Meta reported message delivery failure.');
        return mb_substr($code.$message, 0, 1000);
    }
}
