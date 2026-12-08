<?php

use App\Jobs\DeliverCustomerNotification;
use App\Models\Customer;
use App\Models\CustomerNotificationPreference;\nuse App\Models\CustomerNotificationLog;
use App\Models\NotificationTemplate;
use App\Services\CustomerNotificationService;\nuse App\Services\CustomerNotificationDeliveryService;\nuse App\Services\CustomerNotificationProviderManager;
use Illuminate\Support\Facades\Queue;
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
    $template = NotificationTemplate::create([
        'code' => 'test_notice', 'name' => 'Test notice', 'channel' => 'email',
        'locale' => 'en', 'subject_template' => 'Hello {{customer_name}}',
        'body_template' => 'Welcome {{customer_name}}', 'is_active' => true,
    ]);
    CustomerNotificationPreference::create([
        'customer_id' => $customer->id, 'channel' => 'email',
        'is_enabled' => true, 'consented_at' => now(),
        'consent_source' => 'customer_signed_form',
    ]);

    $service = app(CustomerNotificationService::class);
    $first = $service->queue($customer->id, 'test_notice', 'email', ['customer_name' => 'Asha'], 'test:customer:1');
    $second = $service->queue($customer->id, 'test_notice', 'email', ['customer_name' => 'Asha'], 'test:customer:1');

    expect($first->id)->toBe($second->id);
    $this->assertDatabaseCount('customer_notification_logs', 1);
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
