<?php

namespace App\Services;

use App\Jobs\DeliverCustomerNotification;
use App\Models\Customer;
use App\Models\CustomerNotificationLog;
use App\Models\CustomerNotificationPreference;
use App\Models\NotificationTemplate;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CustomerNotificationService
{
    public function queue(
        int $customerId,
        string $templateCode,
        string $channel,
        array $variables,
        ?string $idempotencyKey = null,
        string $locale = 'en',
    ): CustomerNotificationLog {
        $customer = Customer::findOrFail($customerId);
        $template = NotificationTemplate::query()
            ->where('code', $templateCode)
            ->where('channel', $channel)
            ->where('locale', $locale)
            ->where('is_active', true)
            ->first();

        if (! $template) {
            throw ValidationException::withMessages(['template' => 'No active template exists for this code, channel and locale.']);
        }

        $preference = CustomerNotificationPreference::query()
            ->where('customer_id', $customer->id)
            ->where('channel', $channel)
            ->first();

        if (! $preference || ! $preference->is_enabled || ! $preference->consented_at || $preference->revoked_at) {
            throw ValidationException::withMessages(['consent' => "The customer has not enabled {$channel} notifications."]);
        }

        $recipient = $preference->recipient ?: match ($channel) {
            'email' => $customer->email,
            'sms', 'whatsapp' => $customer->phone,
            default => null,
        };

        if (! is_string($recipient) || trim($recipient) === '') {
            throw ValidationException::withMessages(['recipient' => 'The customer has no valid destination for this channel.']);
        }
        $validRecipient = $channel === 'email'
            ? filter_var($recipient, FILTER_VALIDATE_EMAIL) !== false
            : (bool) preg_match('/^\\+?[0-9]{10,15}$/', $recipient);
        if (! $validRecipient) {
            throw ValidationException::withMessages(['recipient' => 'The saved destination is not valid for this notification channel.']);
        }

        $subject = $this->render($template->subject_template ?? '', $variables);
        $body = $this->render($template->body_template, $variables);
        $rawKey = $idempotencyKey ?: (string) Str::uuid();
        $key = hash('sha256', implode('|', [$customer->id, $templateCode, $channel, $rawKey]));

        try {
            $log = DB::transaction(fn () => CustomerNotificationLog::firstOrCreate(
                ['idempotency_key' => $key],
                [
                    'customer_id' => $customer->id,
                    'notification_template_id' => $template->id,
                    'channel' => $channel,
                    'recipient' => $recipient,
                    'subject' => $subject,
                    'body' => $body,
                    'status' => 'queued',
                    'provider' => $channel === 'email' ? 'mail' : (config('customer-notifications.channels.'.$channel.'.provider') ?: 'http'),
                    'scheduled_at' => now(),
                    'attempts' => 0,
                    'max_attempts' => (int) config('customer-notifications.retry.max_attempts', 4),
                    'metadata' => ['locale' => $template->locale],
                ],
            ));
        } catch (QueryException $exception) {
            // A concurrent request may win the unique idempotency-key insert.
            $log = CustomerNotificationLog::where('idempotency_key', $key)->first();
            if (! $log) {
                throw $exception;
            }
        }

        if ($log->wasRecentlyCreated) {
            DeliverCustomerNotification::dispatch($log->id)->afterCommit();
        }

        return $log;
    }


    /**
     * Queue one notification for each channel with current recorded consent.
     * Missing templates/destinations are skipped without blocking the business workflow.
     */
    public function queueForEnabledChannels(
        int $customerId,
        string $templateCode,
        array $variables,
        string $idempotencyPrefix,
        string $locale = 'en',
    ): array {
        $queued = [];
        $channels = CustomerNotificationPreference::query()
            ->where('customer_id', $customerId)
            ->where('is_enabled', true)
            ->whereNotNull('consented_at')
            ->whereNull('revoked_at')
            ->pluck('channel');

        foreach ($channels as $channel) {
            try {
                $queued[] = $this->queue(
                    $customerId,
                    $templateCode,
                    $channel,
                    $variables,
                    $idempotencyPrefix.':'.$channel,
                    $locale,
                );
            } catch (ValidationException $exception) {
                // An unconfigured template or destination is a channel-level omission.
            }
        }

        return $queued;
    }

    private function render(string $template, array $variables): string
    {
        return preg_replace_callback('/\{\{\s*([a-zA-Z0-9_.]+)\s*\}\}/', function ($matches) use ($variables) {
            $value = data_get($variables, $matches[1]);
            return is_scalar($value) ? (string) $value : '';
        }, $template) ?? '';
    }
}
