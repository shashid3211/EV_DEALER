<?php

use Illuminate\\Support\\Facades\\DB;

beforeEach(function () {
    config([
        'customer-notifications.channels.whatsapp.webhook_verify_token' => 'test-webhook-token',
        'customer-notifications.channels.whatsapp.app_secret' => 'test-meta-app-secret',
    ]);
});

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
