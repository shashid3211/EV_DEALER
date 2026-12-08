<?php

use App\Models\CustomerNotificationLog;
use App\Models\NotificationTemplate;
use App\Services\Providers\MetaWhatsAppCloudProvider;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;

beforeEach(function () {
    config([
        'customer-notifications.channels.whatsapp.phone_number_id' => '123456789012345',
        'customer-notifications.channels.whatsapp.access_token' => 'test-access-token',
        'customer-notifications.channels.whatsapp.graph_version' => 'v27.0',
        'customer-notifications.channels.whatsapp.timeout' => 20,
    ]);
});

function metaWhatsAppNotification(): CustomerNotificationLog
{
    $template = new NotificationTemplate([
        'code' => 'service_update',
        'channel' => 'whatsapp',
        'locale' => 'en',
        'is_active' => true,
    ]);

    $notification = new CustomerNotificationLog([
        'recipient' => '+919876543210',
        'body' => 'Your service estimate is ready.',
        'idempotency_key' => 'test-notification-123',
        'metadata' => ['locale' => 'en'],
    ]);
    $notification->setRelation('template', $template);

    return $notification;
}

it('sends an approved WhatsApp template through Meta Cloud API', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response([
            'messages' => [['id' => 'wamid.test-message-id']],
        ], 200),
    ]);

    $result = app(MetaWhatsAppCloudProvider::class)->send(metaWhatsAppNotification());

    expect($result['reference'])->toBe('wamid.test-message-id')
        ->and($result['metadata']['provider'])->toBe('meta_cloud_api');

    Http::assertSent(function (Request $request) {
        return $request->url() === 'https://graph.facebook.com/v27.0/123456789012345/messages'
            && $request->hasHeader('Authorization', 'Bearer test-access-token')
            && $request['messaging_product'] === 'whatsapp'
            && $request['to'] === '919876543210'
            && $request['type'] === 'template'
            && $request['template']['name'] === 'service_update'
            && $request['template']['language']['code'] === 'en'
            && $request['template']['components'][0]['parameters'][0]['text'] === 'Your service estimate is ready.'
            && $request['biz_opaque_callback_data'] === 'test-notification-123';
    });
});

it('fails clearly when Meta credentials are not configured', function () {
    config(['customer-notifications.channels.whatsapp.access_token' => null]);

    expect(fn () => app(MetaWhatsAppCloudProvider::class)->send(metaWhatsAppNotification()))
        ->toThrow(RuntimeException::class, 'Meta WhatsApp Cloud API');
});

it('does not treat a non-success Meta response as a sent message', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response(['error' => ['message' => 'Template not approved']], 400),
    ]);

    expect(fn () => app(MetaWhatsAppCloudProvider::class)->send(metaWhatsAppNotification()))
        ->toThrow(RuntimeException::class, 'HTTP 400');
});
