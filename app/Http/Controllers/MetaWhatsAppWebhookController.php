<?php

namespace App\\Http\\Controllers;

use App\\Services\\MetaWhatsAppWebhookService;
use Illuminate\\Http\\Request;
use Illuminate\\Http\\Response;

class MetaWhatsAppWebhookController extends Controller
{
    public function verify(Request $request): Response
    {
        $settings = config('customer-notifications.channels.whatsapp', []);
        $verifyToken = $settings['webhook_verify_token'] ?? null;
        $mode = $request->query('hub_mode');
        $providedToken = $request->query('hub_verify_token');
        $challenge = $request->query('hub_challenge');

        abort_unless(
            $mode === 'subscribe'
            && is_string($verifyToken) && $verifyToken !== ''
            && is_string($providedToken) && hash_equals($verifyToken, $providedToken)
            && is_string($challenge) && $challenge !== '',
            403,
        );

        return response($challenge, 200)->header('Content-Type', 'text/plain');
    }

    public function receive(Request $request, MetaWhatsAppWebhookService $webhooks): Response
    {
        $secret = config('customer-notifications.channels.whatsapp.app_secret');
        $signature = $request->header('X-Hub-Signature-256');
        $body = $request->getContent();

        abort_unless(
            is_string($secret) && $secret !== ''
            && is_string($signature)
            && preg_match('/^sha256=[a-f0-9]{64}$/i', $signature) === 1
            && hash_equals('sha256='.hash_hmac('sha256', $body, $secret), strtolower($signature)),
            401,
        );

        $payload = json_decode($body, true);
        abort_unless(is_array($payload), 400, 'Invalid webhook payload.');

        $webhooks->process($payload);

        return response('', 200);
    }
}
