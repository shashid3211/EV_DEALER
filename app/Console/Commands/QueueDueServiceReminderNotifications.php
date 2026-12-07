<?php

namespace App\Console\Commands;

use App\Models\ServiceReminder;
use App\Models\CustomerNotificationLog;
use App\Jobs\DeliverCustomerNotification;
use App\Services\CustomerNotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Throwable;

class QueueDueServiceReminderNotifications extends Command
{
    protected $signature = 'evdms:queue-due-service-reminders';
    protected $description = 'Queue opted-in customer notifications for date-based service reminders';

    public function handle(CustomerNotificationService $notifications): int
    {
        $queued = 0;
        $skipped = 0;

        // Recover jobs whose worker died after marking them as processing.
        CustomerNotificationLog::query()
            ->where('status', 'processing')
            ->where('processing_started_at', '<=', now()->subMinutes(10))
            ->orderBy('id')
            ->chunkById(100, function ($logs) {
                foreach ($logs as $log) {
                    if ($log->attempts >= $log->max_attempts) {
                        $log->update([
                            'status' => 'failed',
                            'failure_reason' => 'Delivery worker stopped before recording a result.',
                            'processing_started_at' => null,
                        ]);
                    } else {
                        $log->update([
                            'status' => 'queued',
                            'next_attempt_at' => now(),
                            'processing_started_at' => null,
                            'failure_reason' => 'Recovered after an interrupted worker attempt.',
                        ]);
                        DeliverCustomerNotification::dispatch($log->id);
                    }
                }
            });

        ServiceReminder::query()
            ->with(['customer', 'vehicle.variant.vehicleModel.brand'])
            ->where('status', 'pending')
            ->whereNotNull('due_at')
            ->where('due_at', '<=', now()->addDays(3))
            ->whereNull('last_notified_at')
            ->orderBy('due_at')
            ->chunkById(100, function ($reminders) use ($notifications, &$queued, &$skipped) {
                foreach ($reminders as $reminder) {
                    $customer = $reminder->customer;
                    $brand = $reminder->vehicle?->variant?->vehicleModel?->brand?->name;
                    $model = $reminder->vehicle?->variant?->vehicleModel?->name;
                    $variant = $reminder->vehicle?->variant?->name;
                    $vehicleName = trim(implode(' ', array_filter([$brand, $model, $variant]))) ?: 'your EV';
                    $variables = [
                        'customer_name' => trim(($customer?->first_name ?? '').' '.($customer?->last_name ?? '')) ?: ($customer?->business_name ?? 'Customer'),
                        'vehicle_name' => $vehicleName,
                        'due_date' => Carbon::parse($reminder->due_at)->format('d M Y'),
                        'showroom_name' => config('app.name', 'EV Dealership'),
                        'reminder_title' => $reminder->title,
                    ];
                    $sentToQueue = 0;
                    foreach (['email', 'sms', 'whatsapp'] as $channel) {
                        try {
                            $notifications->queue(
                                $reminder->customer_id,
                                'service_reminder_notice',
                                $channel,
                                $variables,
                                "service-reminder:{$reminder->id}:{$channel}",
                            );
                            $sentToQueue++;
                        } catch (ValidationException) {
                            // No consent, missing destination or inactive template: safely skip this channel.
                        } catch (Throwable $exception) {
                            report($exception);
                        }
                    }

                    if ($sentToQueue > 0) {
                        $reminder->update(['last_notified_at' => now()]);
                        $queued += $sentToQueue;
                    } else {
                        $skipped++;
                    }
                }
            });

        $this->info("Queued {$queued} channel notification(s); {$skipped} reminder(s) had no eligible channel.");
        return self::SUCCESS;
    }
}
