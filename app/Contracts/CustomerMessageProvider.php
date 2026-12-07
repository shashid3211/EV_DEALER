<?php

namespace App\Contracts;

use App\Models\CustomerNotificationLog;

interface CustomerMessageProvider
{
    /** @return array{reference:?string, metadata?:array} */
    public function send(CustomerNotificationLog $notification): array;
}
