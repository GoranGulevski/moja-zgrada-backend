<?php

namespace App\Events;

use App\Models\Pool;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PoolPublished
{
    use Dispatchable, SerializesModels;

    public Pool $pool;

    public function __construct(Pool $pool)
    {
        $this->pool = $pool;
    }
}
