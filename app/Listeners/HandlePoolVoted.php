<?php

namespace App\Listeners;

use App\Events\PoolVoted;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class HandlePoolVoted
{
    public function handle(PoolVoted $event): void
    {
        // Ако користиш кеш за /pools → очисти
        Cache::tags(['pools'])->flush();

        Log::info("✅ Pool #{$event->pool->id} voted by user {$event->userId}");
    }
}
