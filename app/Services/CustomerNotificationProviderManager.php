<?php

namespace App\Services;

use App\Contracts\CustomerMessageProvider;
use App\Services\Providers\EmailMessageProvider;
use App\Services\Providers\HttpMessageProvider;
use App\Services\Providers\MetaWhatsAppCloudProvider;
use InvalidArgumentException;

class CustomerNotificationProviderManager
{
    public function driver(string $channel): CustomerMessageProvider
    {
        return match ($channel) {
            'email' => app(EmailMessageProvider::class),
            'sms' => new HttpMessageProvider($channel),
            'whatsapp' => app(MetaWhatsAppCloudProvider::class),
            default => throw new InvalidArgumentException("Unsupported notification channel [{$channel}]."),
        };
    }
}
