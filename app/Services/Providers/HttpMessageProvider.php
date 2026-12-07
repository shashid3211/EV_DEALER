<?php

namespace App\Services\Providers;

use App\Contracts\CustomerMessageProvider;
use App\Models\CustomerNotificationLog;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class HttpMessageProvider implements CustomerMessageProvider
{
    public function __construct(private readonly string $channel)
    {
    }

    public function send(CustomerNotificationLog $notification): array
    {
        $settings = config("customer-notifications.channels.{$this->channel}", []);
        $endpoint = $settings['endpoint'] ?? null;
        $token = $settings['token'] ?? null;

        if (! $endpoint || ! $token) {
            throw new RuntimeException(strtoupper($this->channel).' provider endpoint/token is not configured.');
        }

        $response = Http::acceptJson()
            ->asJson()
            ->withToken($token)
            ->withHeaders([
                'Idempotency-Key' => $notification->idempotency_key ?: 'notification-'.$notification->id,
            ])
            ->timeout((int) ($settings['timeout'] ?? 15))
            ->post($endpoint, [
                'to' => $notification->recipient,
                'subject' => $notification->subject,
                'message' => $notification->body,
                'channel' => $notification->channel,
                'client_reference' => (string) $notification->id,
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Provider returned HTTP '.$response->status().': '.substr($response->body(), 0, 1000));
        }

        $reference = data_get($response->json(), $settings['reference_json_path'] ?? 'id');
        return [
            'reference' => is_scalar($reference) ? (string) $reference : null,
            'metadata' => ['http_status' => $response->status()],
        ];
    }
}
