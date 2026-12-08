<?php

use App\Jobs\DeliverCustomerNotification;
use App\Models\Customer;
use App\Models\CustomerNotificationLog;
use App\Models\CustomerNotificationPreference;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use App\Models\NotificationTemplate;
use App\Services\CustomerNotificationDeliveryService;
use App\Services\CustomerNotificationProviderManager;
use App\Services\CustomerNotificationService;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

function notificationTestCustomer(): Customer
{
    return Customer::create([
        'customer_code' => 'NTF-'.strtoupper(\Illuminate\Support\Str::random(8)),
        'customer_type' => 'individual',
        'first_name' => 'Test',
        'last_name' => 'Customer',
        'phone' => '9876543210',
        'email' => 'test.customer@example.test',
        'is_active' => true,
    ]);
}

function notificationTestWhatsAppTemplate(string $code = 'test_document'): NotificationTemplate
{
    return NotificationTemplate::create([
        'code' => $code,
        'name' => 'Test WhatsApp document',
        'channel' => 'whatsapp',
        'locale' => 'en',
        'body_template' => 'Hello {{customer_name}}, document {{document_number}} is attached.',
        'is_active' => true,
    ]);
}

function notificationTestWhatsAppConsent(Customer $customer): CustomerNotificationPreference
{
    return CustomerNotificationPreference::create([
        'customer_id' => $customer->id,
        'channel' => 'whatsapp',
        'recipient' => '+919876543210',
        'is_enabled' => true,
        'consented_at' => now(),
        'consent_source' => 'customer_signed_form',
    ]);
}

it('refuses to queue a notification when channel consent is missing', function () {
    $customer = notificationTestCustomer();
    NotificationTemplate::create([
        'code' => 'test_notice', 'name' => 'Test notice', 'channel' => 'email',
        'locale' => 'en', 'subject_template' => 'Hello {{customer_name}}',
        'body_template' => 'Welcome {{customer_name}}', 'is_active' => true,
    ]);

    expect(fn () => app(CustomerNotificationService::class)->queue(
        $customer->id, 'test_notice', 'email', ['customer_name' => 'Test'],
    ))->toThrow(ValidationException::class);

    $this->assertDatabaseCount('customer_notification_logs', 0);
});

it('queues an opted-in notification and reuses its idempotency key', function () {
    $customer = notificationTestCustomer();
    NotificationTemplate::create([
        'code' => 'test_notice', 'name' => 'Test notice', 'channel' => 'email',
        'locale' => 'en', 'subject_template' => 'Hello {{customer_name}}',
        'body_template' => 'Welcome {{customer_name}}', 'is_active' => true,
    ]);
    CustomerNotificationPreference::create([
        'customer_id' => $customer->id, 'channel' => 'email',
        'is_enabled' => true, 'consented_at' => now(),
        'consent_source' => 'customer_signed_form',
    ]);
    Queue::fake();

    $service = app(CustomerNotificationService::class);
    $first = $service->queue($customer->id, 'test_notice', 'email', ['customer_name' => 'Asha'], 'test:customer:1');
    $second = $service->queue($customer->id, 'test_notice', 'email', ['customer_name' => 'Asha'], 'test:customer:1');

    expect($first->id)->toBe($second->id);
    $this->assertDatabaseCount('customer_notification_logs', 1);
    Queue::assertPushed(DeliverCustomerNotification::class, 1);
});

it('does not send after consent has been revoked', function () {
    $customer = notificationTestCustomer();
    NotificationTemplate::create([
        'code' => 'test_notice', 'name' => 'Test notice', 'channel' => 'sms',
        'locale' => 'en', 'body_template' => 'Hello', 'is_active' => true,
    ]);
    CustomerNotificationPreference::create([
        'customer_id' => $customer->id, 'channel' => 'sms',
        'is_enabled' => false, 'consented_at' => now()->subDay(),
        'revoked_at' => now(), 'consent_source' => 'customer_signed_form',
    ]);

    expect(fn () => app(CustomerNotificationService::class)->queue(
        $customer->id, 'test_notice', 'sms', [],
    ))->toThrow(ValidationException::class);
});

it('cancels a queued notification if consent is revoked before delivery', function () {
    $customer = notificationTestCustomer();
    NotificationTemplate::create([
        'code' => 'revocation_notice', 'name' => 'Revocation notice', 'channel' => 'email',
        'locale' => 'en', 'subject_template' => 'Notice', 'body_template' => 'Notice body', 'is_active' => true,
    ]);
    $preference = CustomerNotificationPreference::create([
        'customer_id' => $customer->id, 'channel' => 'email',
        'is_enabled' => true, 'consented_at' => now(),
        'consent_source' => 'customer_signed_form',
    ]);
    $log = CustomerNotificationLog::create([
        'customer_id' => $customer->id, 'channel' => 'email',
        'recipient' => $customer->email, 'subject' => 'Notice', 'body' => 'Notice body',
        'status' => 'queued', 'attempts' => 0, 'max_attempts' => 4,
        'idempotency_key' => 'revocation:test:1',
    ]);
    $preference->update(['is_enabled' => false, 'revoked_at' => now()]);

    $providerManager = Mockery::mock(CustomerNotificationProviderManager::class);
    $providerManager->shouldNotReceive('driver');
    app()->instance(CustomerNotificationProviderManager::class, $providerManager);

    app(CustomerNotificationDeliveryService::class)->deliver($log->id);

    $this->assertDatabaseHas('customer_notification_logs', [
        'id' => $log->id,
        'status' => 'cancelled',
    ]);
});

it('queues a private WhatsApp PDF with document metadata for an opted-in customer', function () {
    $customer = notificationTestCustomer();
    notificationTestWhatsAppTemplate();
    notificationTestWhatsAppConsent($customer);
    Queue::fake();
    Storage::fake('local');

    $path = 'whatsapp-documents/quotations/quotation-test.pdf';
    Storage::disk('local')->put($path, '%PDF-1.7 test document bytes');

    $log = app(CustomerNotificationService::class)->queueDocument(
        $customer->id,
        'test_document',
        ['customer_name' => 'Test Customer', 'document_number' => 'QUO-000001'],
        $path,
        'QUO-000001.pdf',
        'Quotation QUO-000001',
        'quotation:1:pdf:1',
    );

    expect($log->status)->toBe('queued')
        ->and($log->channel)->toBe('whatsapp')
        ->and($log->body)->toContain('QUO-000001')
        ->and(data_get($log->metadata, 'document.disk'))->toBe('local')
        ->and(data_get($log->metadata, 'document.path'))->toBe($path)
        ->and(data_get($log->metadata, 'document.filename'))->toBe('QUO-000001.pdf')
        ->and(data_get($log->metadata, 'document.caption'))->toBe('Quotation QUO-000001');

    Queue::assertPushed(DeliverCustomerNotification::class, 1);
});

it('rejects a public or traversal path when queueing a WhatsApp PDF', function () {
    $customer = notificationTestCustomer();
    notificationTestWhatsAppTemplate();
    notificationTestWhatsAppConsent($customer);
    Queue::fake();
    Storage::fake('local');

    expect(fn () => app(CustomerNotificationService::class)->queueDocument(
        $customer->id,
        'test_document',
        ['customer_name' => 'Test Customer', 'document_number' => 'QUO-000001'],
        'public/../quotation.pdf',
        'QUO-000001.pdf',
        'Quotation QUO-000001',
    ))->toThrow(ValidationException::class);

    $this->assertDatabaseCount('customer_notification_logs', 0);
    Queue::assertNothingPushed();
});

it('rejects WhatsApp PDF queueing when consent is absent even if the PDF exists', function () {
    $customer = notificationTestCustomer();
    notificationTestWhatsAppTemplate();
    Queue::fake();
    Storage::fake('local');
    $path = 'whatsapp-documents/quotations/quotation-no-consent.pdf';
    Storage::disk('local')->put($path, '%PDF-1.7 test document bytes');

    expect(fn () => app(CustomerNotificationService::class)->queueDocument(
        $customer->id,
        'test_document',
        ['customer_name' => 'Test Customer', 'document_number' => 'QUO-000002'],
        $path,
        'QUO-000002.pdf',
        'Quotation QUO-000002',
    ))->toThrow(ValidationException::class);

    $this->assertDatabaseCount('customer_notification_logs', 0);
    Queue::assertNothingPushed();
});


function notificationRetryUser(): User
{
    $user = User::create([
        'name' => 'Notification Retry Tester',
        'email' => 'retry.tester+'.\Illuminate\Support\Str::random(8).'@example.test',
        'password' => 'password',
        'is_active' => true,
    ]);
    $permission = Permission::findOrCreate('notifications.logs.retry', 'web');
    $user->givePermissionTo($permission);

    return $user;
}

function failedNotificationForRetry(Customer $customer, array $metadata = []): CustomerNotificationLog
{
    $template = NotificationTemplate::create([
        'code' => 'retry_notice_'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(6)),
        'name' => 'Retry notice',
        'channel' => 'whatsapp',
        'locale' => 'en',
        'body_template' => 'Retry notice',
        'is_active' => true,
    ]);

    return CustomerNotificationLog::create([
        'customer_id' => $customer->id,
        'notification_template_id' => $template->id,
        'channel' => 'whatsapp',
        'recipient' => '+919876543210',
        'body' => 'Retry notice',
        'status' => 'failed',
        'provider' => 'meta_whatsapp',
        'failure_reason' => 'Original failure',
        'metadata' => $metadata,
        'idempotency_key' => 'retry-source:'.\Illuminate\Support\Str::uuid(),
        'attempts' => 4,
        'max_attempts' => 4,
    ]);
}

it('creates a separate retry using the latest consented WhatsApp destination', function () {
    $customer = notificationTestCustomer();
    $preference = notificationTestWhatsAppConsent($customer);
    $source = failedNotificationForRetry($customer);
    $preference->update(['recipient' => '+919999999999']);
    Queue::fake();

    $this->actingAs(notificationRetryUser())
        ->patch(route('notifications.logs.retry', $source))
        ->assertRedirect();

    $retry = CustomerNotificationLog::query()->where('retry_of_notification_id', $source->id)->sole();
    expect($retry->recipient)->toBe('+919999999999')
        ->and($retry->status)->toBe('queued')
        ->and($retry->attempts)->toBe(0)
        ->and($source->fresh()->status)->toBe('failed')
        ->and($source->fresh()->failure_reason)->toBe('Original failure');

    Queue::assertPushed(DeliverCustomerNotification::class, 1);
});

it('rejects retry when WhatsApp consent has been revoked and leaves the source unchanged', function () {
    $customer = notificationTestCustomer();
    $preference = notificationTestWhatsAppConsent($customer);
    $source = failedNotificationForRetry($customer);
    $preference->update(['is_enabled' => false, 'revoked_at' => now()]);
    Queue::fake();

    $this->actingAs(notificationRetryUser())
        ->patch(route('notifications.logs.retry', $source))
        ->assertUnprocessable();

    expect($source->fresh()->status)->toBe('failed')
        ->and($source->fresh()->failure_reason)->toBe('Original failure');
    $this->assertDatabaseMissing('customer_notification_logs', [
        'retry_of_notification_id' => $source->id,
    ]);
    Queue::assertNothingPushed();
});

it('rejects retry of a stored document snapshot and requires a fresh PDF', function () {
    $customer = notificationTestCustomer();
    notificationTestWhatsAppConsent($customer);
    $source = failedNotificationForRetry($customer, [
        'document' => [
            'disk' => 'local',
            'path' => 'whatsapp-documents/quotations/old.pdf',
            'filename' => 'QUO-000001.pdf',
        ],
    ]);
    Queue::fake();

    $this->actingAs(notificationRetryUser())
        ->patch(route('notifications.logs.retry', $source))
        ->assertUnprocessable();

    expect($source->fresh()->status)->toBe('failed')
        ->and($source->fresh()->failure_reason)->toBe('Original failure');
    $this->assertDatabaseMissing('customer_notification_logs', [
        'retry_of_notification_id' => $source->id,
    ]);
    Queue::assertNothingPushed();
});
