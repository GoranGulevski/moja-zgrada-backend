<?php

namespace App\Events;

use App\Models\Pool;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PoolVoted
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public Pool $pool;
    public int $userId;

    public function __construct(Pool $pool, int $userId)
    {
        $this->pool = $pool;
        $this->userId = $userId;
    }
}
