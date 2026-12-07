<?php

namespace App\Services\Providers;

use App\Contracts\CustomerMessageProvider;
use App\Models\CustomerNotificationLog;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use InvalidArgumentException;

class EmailMessageProvider implements CustomerMessageProvider
{
    public function send(CustomerNotificationLog $notification): array
    {
        if (! filter_var($notification->recipient, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('The notification recipient is not a valid email address.');
        }

        $fromAddress = config('customer-notifications.email.from_address');
        $fromName = config('customer-notifications.email.from_name');
        if (! $fromAddress) {
            throw new InvalidArgumentException('Notification email sender is not configured.');
        }

        Mail::raw($notification->body, function ($message) use ($notification, $fromAddress, $fromName) {
            $message->to($notification->recipient)
                ->from($fromAddress, $fromName ?: config('app.name'))
                ->subject($notification->subject ?: config('app.name').' notification');
        });

        return ['reference' => 'mail-'.$notification->id.'-'.Str::uuid()];
    }
}
