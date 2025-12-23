<?php

use App\Services\PushService;

if (!function_exists('push')) {
    function push(): PushService
    {
        return PushService::make();
    }
}

