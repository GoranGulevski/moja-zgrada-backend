<?php

namespace App\Listeners;

use App\Events\PoolPublished;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class HandlePoolPublished
{
    public function handle(PoolPublished $event): void
    {
        // Инвалидација на кеш (ако користиме caching за /pools)
        Cache::flush();

        Log::info("📢 New pool published: ID {$event->pool->id}");
    }
}
