<?php

use App\Models\CustomerNotificationLog;
use App\Models\NotificationTemplate;
use App\Services\Providers\MetaWhatsAppCloudProvider;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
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
        ->toThrow(\RuntimeException::class, 'Meta WhatsApp Cloud API');
});

it('does not treat a non-success Meta response as a sent message', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response(['error' => ['message' => 'Template not approved']], 400),
    ]);

    expect(fn () => app(MetaWhatsAppCloudProvider::class)->send(metaWhatsAppNotification()))
        ->toThrow(RuntimeException::class, 'HTTP 400');
});

it('uploads a private PDF to Meta and sends it in an approved document-header template', function () {
    Storage::fake('local');
    Storage::disk('local')->put('whatsapp-documents/test-invoice.pdf', "%PDF-1.7\nEV Dealer test invoice\n%%EOF");

    Http::fake([
        'graph.facebook.com/*' => function (Request $request) {
            if (str_ends_with($request->url(), '/media')) {
                return Http::response(['id' => 'meta-media-123'], 200);
            }

            return Http::response([
                'messages' => [['id' => 'wamid.document-message-123']],
            ], 200);
        },
    ]);

    $notification = metaWhatsAppNotification();
    $notification->setAttribute('metadata', [
        'locale' => 'en',
        'document' => [
            'disk' => 'local',
            'path' => 'whatsapp-documents/test-invoice.pdf',
            'filename' => 'EV-Invoice-INV-1001.pdf',
            'caption' => 'Invoice INV-1001',
        ],
    ]);

    $result = app(MetaWhatsAppCloudProvider::class)->send($notification);

    expect($result['reference'])->toBe('wamid.document-message-123')
        ->and($result['metadata']['meta_media_id'])->toBe('meta-media-123');

    Http::assertSent(fn (Request $request) =>
        str_ends_with($request->url(), '/media')
        && $request->hasHeader('Authorization', 'Bearer test-access-token')
        && str_contains($request->header('Content-Type')[0] ?? '', 'multipart/form-data')
        && str_contains($request->body(), '%PDF-1.7')
    );

    Http::assertSent(fn (Request $request) =>
        str_ends_with($request->url(), '/messages')
        && $request['template']['components'][0]['type'] === 'header'
        && $request['template']['components'][0]['parameters'][0]['document']['id'] === 'meta-media-123'
        && $request['template']['components'][0]['parameters'][0]['document']['filename'] === 'EV-Invoice-INV-1001.pdf'
        && $request['template']['components'][1]['type'] === 'body'
        && str_contains($request['template']['components'][1]['parameters'][0]['text'], 'Invoice INV-1001')
    );
});

it('rejects a private attachment that is not a PDF before calling Meta', function () {
    Storage::fake('local');
    Storage::disk('local')->put('whatsapp-documents/not-a-pdf.pdf', 'plain text');

    Http::fake();

    $notification = metaWhatsAppNotification();
    $notification->setAttribute('metadata', [
        'locale' => 'en',
        'document' => [
            'disk' => 'local',
            'path' => 'whatsapp-documents/not-a-pdf.pdf',
            'filename' => 'not-a-pdf.pdf',
        ],
    ]);

    expect(fn () => app(MetaWhatsAppCloudProvider::class)->send($notification))
        ->toThrow(RuntimeException::class, 'not a valid PDF');

    Http::assertNothingSent();
});

it('rejects public or traversal paths in WhatsApp document metadata', function () {
    Http::fake();

    $notification = metaWhatsAppNotification();
    $notification->setAttribute('metadata', [
        'locale' => 'en',
        'document' => [
            'disk' => 'public',
            'path' => '../public/invoice.pdf',
            'filename' => 'invoice.pdf',
        ],
    ]);

    expect(fn () => app(MetaWhatsAppCloudProvider::class)->send($notification))
        ->toThrow(RuntimeException::class, 'invalid or references a non-private PDF path');

    Http::assertNothingSent();
});
