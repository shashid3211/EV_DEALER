<?php

namespace App\\Services;

use App\\Models\\CustomerNotificationLog;
use Illuminate\\Support\\Carbon;
use Illuminate\\Support\\Facades\\DB;

class MetaWhatsAppWebhookService
{
    public function process(array $payload): void
    {
        foreach (($payload['entry'] ?? []) as $entry) {
            foreach (($entry['changes'] ?? []) as $change) {
                foreach (($change['value']['statuses'] ?? []) as $status) {
                    if (! is_array($status)) {
                        continue;
                    }

                    $messageId = $status['id'] ?? null;
                    $state = $status['status'] ?? null;
                    if (! is_string($messageId) || $messageId === ''
                        || ! in_array($state, ['sent', 'delivered', 'read', 'failed'], true)) {
                        continue;
                    }

                    $timestamp = isset($status['timestamp']) && is_numeric($status['timestamp'])
                        ? Carbon::createFromTimestampUTC((int) $status['timestamp'])
                        : null;
                    $errors = array_slice(is_array($status['errors'] ?? null) ? $status['errors'] : [], 0, 3);
                    $failureReason = $state === 'failed'
                        ? $this->failureReason($errors)
                        : null;
                    $eventKey = hash('sha256', implode('|', [
                        $messageId,
                        $state,
                        (string) ($status['timestamp'] ?? ''),
                        json_encode($errors, JSON_UNESCAPED_SLASHES) ?: '',
                    ]));

                    DB::transaction(function () use ($messageId, $state, $timestamp, $errors, $failureReason, $eventKey, $status) {
                        $inserted = DB::table('customer_notification_webhook_events')->insertOrIgnore([
                            'provider' => 'meta_whatsapp',
                            'event_key' => $eventKey,
                            'message_id' => $messageId,
                            'status' => $state,
                            'payload' => json_encode([
                                'recipient_id' => $status['recipient_id'] ?? null,
                                'timestamp' => $status['timestamp'] ?? null,
                                'errors' => $errors,
                            ], JSON_UNESCAPED_SLASHES),
                            'processed_at' => now(),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);

                        if ($inserted === 0) {
                            return;
                        }

                        $notification = CustomerNotificationLog::query()
                            ->where('channel', 'whatsapp')
                            ->where('provider_reference', $messageId)
                            ->lockForUpdate()
                            ->first();

                        if (! $notification) {
                            return;
                        }

                        $current = $notification->status;
                        $rank = ['sent' => 1, 'delivered' => 2, 'read' => 3];
                        if (isset($rank[$current]) && isset($rank[$state]) && $rank[$state] < $rank[$current]) {
                            return;
                        }
                        if (in_array($current, ['delivered', 'read'], true) && $state === 'failed') {
                            return;
                        }
                        if (in_array($current, ['read', 'failed'], true) && $state !== 'read' && $state !== 'failed') {
                            return;
                        }

                        $updates = ['status' => $state];
                        if ($state === 'sent' && ! $notification->sent_at) {
                            $updates['sent_at'] = $timestamp ?? now();
                        }
                        if ($state === 'delivered') {
                            $updates['delivered_at'] = $timestamp ?? now();
                            if (! $notification->sent_at) {
                                $updates['sent_at'] = $timestamp ?? now();
                            }
                        }
                        if ($state === 'read') {
                            $updates['read_at'] = $timestamp ?? now();
                            if (! $notification->delivered_at) {
                                $updates['delivered_at'] = $timestamp ?? now();
                            }
                            if (! $notification->sent_at) {
                                $updates['sent_at'] = $timestamp ?? now();
                            }
                        }
                        if ($state === 'failed') {
                            $updates['failure_reason'] = $failureReason;
                        } else {
                            $updates['failure_reason'] = null;
                        }

                        $notification->update($updates);
                    });
                }
            }
        }
    }

    private function failureReason(array $errors): string
    {
        $first = $errors[0] ?? [];
        $code = isset($first['code']) ? 'Code '.(string) $first['code'].': ' : '';
        $message = is_string($first['title'] ?? null)
            ? $first['title']
            : (is_string($first['message'] ?? null) ? $first['message'] : 'Meta reported message delivery failure.');

        return mb_substr($code.$message, 0, 1000);
    }
}
