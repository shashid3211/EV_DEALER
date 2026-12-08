<?php

namespace App\Services\Providers;

use App\Contracts\CustomerMessageProvider;
use App\Models\CustomerNotificationLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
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
        $document = data_get($notification->metadata ?? [], 'document');
        $bodyText = trim($notification->body.((is_array($document) && ! empty($document['caption'])) ? "\n".$document['caption'] : ''));
        $documentMediaId = is_array($document) ? $this->uploadPdf($document, $phoneNumberId, $accessToken, $graphVersion, $settings) : null;
        $components = [];

        if ($documentMediaId) {
            $components[] = [
                'type' => 'header',
                'parameters' => [[
                    'type' => 'document',
                    'document' => [
                        'id' => $documentMediaId,
                        'filename' => $document['filename'],
                    ],
                ]],
            ];
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $recipient,
            'type' => 'template',
            'template' => [
                'name' => $templateName,
                'language' => ['code' => $locale],
                'components' => array_merge($components, [[
                    'type' => 'body',
                    'parameters' => [[
                        'type' => 'text',
                        'text' => $bodyText,
                    ]],
                ]]),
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
                'meta_media_id' => $documentMediaId,
            ],
        ];
    }

    /**
     * Upload a PDF from private application storage to Meta and return its media ID.
     */
    private function uploadPdf(
        array $document,
        string $phoneNumberId,
        string $accessToken,
        string $graphVersion,
        array $settings,
    ): string {
        $path = $document['path'] ?? null;
        $filename = $document['filename'] ?? null;

        if (($document['disk'] ?? null) !== 'local'
            || ! is_string($path)
            || ! preg_match('#^whatsapp-documents/[A-Za-z0-9/_-]+\.pdf$#', $path)
            || str_contains($path, '..')
            || ! is_string($filename)
            || basename($filename) !== $filename
            || ! preg_match('/^[A-Za-z0-9][A-Za-z0-9._ -]{0,119}\.pdf$/i', $filename)) {
            throw new RuntimeException('WhatsApp document metadata is invalid or references a non-private PDF path.');
        }

        $disk = Storage::disk('local');
        if (! $disk->exists($path)) {
            throw new RuntimeException('The private WhatsApp PDF does not exist.');
        }

        $size = $disk->size($path);
        if ($size < 8 || $size > 100 * 1024 * 1024) {
            throw new RuntimeException('WhatsApp PDF must be non-empty and no larger than 100 MB.');
        }

        $absolutePath = $disk->path($path);
        $handle = fopen($absolutePath, 'rb');
        if ($handle === false) {
            throw new RuntimeException('The private WhatsApp PDF could not be opened for upload.');
        }

        try {
            $signature = fread($handle, 5);
            if ($signature !== '%PDF-') {
                throw new RuntimeException('The WhatsApp attachment is not a valid PDF file.');
            }
            rewind($handle);

            $response = Http::acceptJson()
                ->withToken($accessToken)
                ->timeout((int) ($settings['timeout'] ?? 20))
                ->attach('file', $handle, $filename, ['Content-Type' => 'application/pdf'])
                ->post("https://graph.facebook.com/{$graphVersion}/{$phoneNumberId}/media", [
                    'messaging_product' => 'whatsapp',
                ]);
        } finally {
            fclose($handle);
        }

        if ($response->failed()) {
            throw new RuntimeException(
                'Meta WhatsApp media upload returned HTTP '.$response->status().': '.substr($response->body(), 0, 1000),
            );
        }

        $mediaId = data_get($response->json(), 'id');
        if (! is_string($mediaId) || $mediaId === '') {
            throw new RuntimeException('Meta WhatsApp media upload returned no media ID.');
        }

        return $mediaId;
    }

}
