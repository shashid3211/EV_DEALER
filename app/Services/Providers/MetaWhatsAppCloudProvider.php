<?php

namespace App\Services\Providers;

use App\Contracts\CustomerMessageProvider;
use App\Models\CustomerNotificationLog;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MetaWhatsAppCloudProvider implements CustomerMessageProvider
{
    public function send(CustomerNotificationLog $notification): array
    {
        $settings = config('customer-notifications.channels.whatsapp', []);
        $phoneNumberId = $settings['phone_number_id'] ?? null;
        $accessToken = $settings['access_token'] ?? null;
        $graphVersion = $settings['graph_version'] ?? null;

        if (! $phoneNumberId || ! $accessToken || ! $graphVersion) {
            throw new RuntimeException('Meta WhatsApp Cloud API phone number ID, access token and Graph API version must be configured.');
        }

        if (! preg_match('/^v[0-9]+\.[0-9]+$/', (string) $graphVersion)) {
            throw new RuntimeException('Meta WhatsApp Graph API version must use the format vNN.N.');
        }

        $template = $notification->template;
        if (! $template || ! $template->is_active || $template->channel !== 'whatsapp') {
            throw new RuntimeException('An active WhatsApp notification template is required for Meta delivery.');
        }

        // Initial integration contract: the approved Meta template uses one BODY text parameter.
        // Its Meta template name must exactly match the dealership notification template code.
        $templateName = strtolower((string) $template->code);
        if (! preg_match('/^[a-z0-9_]+$/', $templateName)) {
            throw new RuntimeException('WhatsApp template code must be a valid Meta template name.');
        }

        $recipient = preg_replace('/\D+/', '', (string) $notification->recipient);
        if (! $recipient || strlen($recipient) < 10 || strlen($recipient) > 15) {
            throw new RuntimeException('WhatsApp recipient must be a valid international phone number.');
        }

        $locale = str_replace('_', '-', (string) (data_get($notification->metadata ?? [], 'locale') ?: $template->locale ?: 'en'));
        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $recipient,
            'type' => 'template',
            'template' => [
                'name' => $templateName,
                'language' => ['code' => $locale],
                'components' => [[
                    'type' => 'body',
                    'parameters' => [[
                        'type' => 'text',
                        'text' => $notification->body,
                    ]],
                ]],
            ],
            'biz_opaque_callback_data' => (string) ($notification->idempotency_key ?: $notification->id),
        ];

        $response = Http::acceptJson()
            ->asJson()
            ->withToken($accessToken)
            ->timeout((int) ($settings['timeout'] ?? 20))
            ->post("https://graph.facebook.com/{$graphVersion}/{$phoneNumberId}/messages", $payload);

        if ($response->failed()) {
            throw new RuntimeException(
                'Meta WhatsApp Cloud API returned HTTP '.$response->status().': '.substr($response->body(), 0, 1000),
            );
        }

        $messageId = data_get($response->json(), 'messages.0.id');
        if (! is_string($messageId) || $messageId === '') {
            throw new RuntimeException('Meta WhatsApp Cloud API accepted no message ID in its response.');
        }

        return [
            'reference' => $messageId,
            'metadata' => [
                'provider' => 'meta_cloud_api',
                'graph_version' => $graphVersion,
                'meta_message_id' => $messageId,
                'meta_template_name' => $templateName,
            ],
        ];
    }
}
