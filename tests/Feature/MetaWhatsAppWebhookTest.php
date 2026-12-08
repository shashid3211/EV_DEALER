<?php

use App\Models\Customer;
use App\Models\CustomerNotificationLog;
use App\Services\MetaWhatsAppWebhookService;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    config([
        'customer-notifications.channels.whatsapp.webhook_verify_token' => 'test-webhook-token',
        'customer-notifications.channels.whatsapp.app_secret' => 'test-meta-app-secret',
    ]);
});

function webhookTestLog(string $providerReference, string $status = 'sent'): CustomerNotificationLog
{
    $customer = Customer::create([
        'customer_code' => 'WH-'.strtoupper(\Illuminate\Support\Str::random(8)),
        'customer_type' => 'individual',
        'first_name' => 'Webhook',
        'last_name' => 'Customer',
        'phone' => '9876543210',
        'email' => 'webhook.customer@example.test',
        'is_active' => true,
    ]);

    return CustomerNotificationLog::create([
        'customer_id' => $customer->id,
        'channel' => 'whatsapp',
        'recipient' => '+919876543210',
        'body' => 'Webhook regression test',
        'status' => $status,
        'provider' => 'meta_whatsapp',
        'provider_reference' => $providerReference,
        'sent_at' => now()->subMinute(),
        'attempts' => 1,
        'max_attempts' => 4,
        'idempotency_key' => 'webhook:'.\Illuminate\Support\Str::uuid(),
    ]);
}

function webhookStatusPayload(string $messageId, string $state, int $timestamp = 1796724000, array $errors = []): array
{
    return [
        'entry' => [[
            'changes' => [[
                'value' => ['statuses' => [[
                    'id' => $messageId,
                    'status' => $state,
                    'timestamp' => (string) $timestamp,
                    'recipient_id' => '919876543210',
                    'errors' => $errors,
                ]],
            ]],
        ]],
    ];
}

it('returns the Meta webhook challenge for the configured verification token', function () {
    $this->get('/webhooks/meta/whatsapp?hub.mode=subscribe&hub.verify_token=test-webhook-token&hub.challenge=challenge-123')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertSeeText('challenge-123');
});

it('rejects an invalid Meta webhook verification token', function () {
    $this->get('/webhooks/meta/whatsapp?hub.mode=subscribe&hub.verify_token=wrong-token&hub.challenge=challenge-123')
        ->assertForbidden();
});

it('rejects webhook posts with an invalid signature', function () {
    $this->call('POST', '/webhooks/meta/whatsapp', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.str_repeat('0', 64),
    ], '{"object":"whatsapp_business_account","entry":[]}')->assertUnauthorized();
});

it('accepts a validly signed webhook payload', function () {
    $body = json_encode(['object' => 'whatsapp_business_account', 'entry' => []]);
    $signature = 'sha256='.hash_hmac('sha256', $body, 'test-meta-app-secret');

    $this->call('POST', '/webhooks/meta/whatsapp', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_HUB_SIGNATURE_256' => $signature,
    ], $body)->assertOk();
});

it('fails closed when the Meta app secret is not configured', function () {
    config(['customer-notifications.channels.whatsapp.app_secret' => null]);

    $body = '{"object":"whatsapp_business_account","entry":[]}';
    $signature = 'sha256='.hash_hmac('sha256', $body, 'test-meta-app-secret');

    $this->call('POST', '/webhooks/meta/whatsapp', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_HUB_SIGNATURE_256' => $signature,
    ], $body)->assertUnauthorized();
});

it('keeps an early webhook pending and reconciles it after the provider reference is saved', function () {
    $service = app(MetaWhatsAppWebhookService::class);
    $service->process(webhookStatusPayload('wamid.early-123', 'delivered'));

    $event = DB::table('customer_notification_webhook_events')
        ->where('message_id', 'wamid.early-123')->first();
    expect($event)->not->toBeNull()
        ->and($event->processed_at)->toBeNull();

    $log = webhookTestLog('wamid.early-123');
    $service->reconcilePendingForMessage('wamid.early-123');

    $log->refresh();
    expect($log->status)->toBe('delivered')
        ->and($log->delivered_at)->not->toBeNull();

    $this->assertDatabaseHas('customer_notification_webhook_events', [
        'message_id' => 'wamid.early-123',
    ]);
    expect(DB::table('customer_notification_webhook_events')
        ->where('message_id', 'wamid.early-123')->value('processed_at'))->not->toBeNull();
});

it('processes duplicate webhook deliveries idempotently and preserves read status', function () {
    $log = webhookTestLog('wamid.read-123');
    $service = app(MetaWhatsAppWebhookService::class);
    $payload = webhookStatusPayload('wamid.read-123', 'read');

    $service->process($payload);
    $service->process($payload);

    $log->refresh();
    expect($log->status)->toBe('read')
        ->and($log->read_at)->not->toBeNull()
        ->and($log->delivered_at)->not->toBeNull();

    expect(DB::table('customer_notification_webhook_events')
        ->where('message_id', 'wamid.read-123')->count())->toBe(1);
});

it('does not downgrade a delivered notification when a late sent event arrives', function () {
    $log = webhookTestLog('wamid.delivered-123', 'delivered');
    $service = app(MetaWhatsAppWebhookService::class);
    $service->process(webhookStatusPayload('wamid.delivered-123', 'sent', 1796723990));

    expect($log->fresh()->status)->toBe('delivered');
});

it('keeps a failed provider message terminal when a later read event arrives', function () {
    $log = webhookTestLog('wamid.failed-123', 'failed');
    $log->update(['failure_reason' => 'Meta rejected the message.']);
    $service = app(MetaWhatsAppWebhookService::class);
    $service->process(webhookStatusPayload('wamid.failed-123', 'read'));

    expect($log->fresh()->status)->toBe('failed')
        ->and($log->fresh()->failure_reason)->toBe('Meta rejected the message.');
});

it('links a new retry record to its failed source without changing the source record', function () {
    $source = webhookTestLog('wamid.retry-source', 'failed');
    $source->update(['failure_reason' => 'Original provider failure.']);

    $retry = CustomerNotificationLog::create([
        'retry_of_notification_id' => $source->id,
        'customer_id' => $source->customer_id,
        'channel' => $source->channel,
        'recipient' => $source->recipient,
        'body' => $source->body,
        'status' => 'queued',
        'provider' => $source->provider,
        'provider_reference' => null,
        'failure_reason' => null,
        'metadata' => $source->metadata ?? [],
        'idempotency_key' => 'retry:'.\\Illuminate\\Support\\Str::uuid(),
        'attempts' => 0,
        'max_attempts' => 4,
    ]);

    expect($source->fresh()->status)->toBe('failed')
        ->and($source->fresh()->provider_reference)->toBe('wamid.retry-source')
        ->and($source->fresh()->failure_reason)->toBe('Original provider failure.')
        ->and($retry->retryOf->id)->toBe($source->id)
        ->and($source->retries()->count())->toBe(1);
});
