<?php

namespace App\Services;

use App\Contracts\CustomerMessageProvider;
use App\Services\Providers\EmailMessageProvider;
use App\Services\Providers\HttpMessageProvider;
use InvalidArgumentException;

class CustomerNotificationProviderManager
{
    public function driver(string $channel): CustomerMessageProvider
    {
        return match ($channel) {
            'email' => app(EmailMessageProvider::class),
            'sms', 'whatsapp' => new HttpMessageProvider($channel),
            default => throw new InvalidArgumentException("Unsupported notification channel [{$channel}]."),
        };
    }
}
