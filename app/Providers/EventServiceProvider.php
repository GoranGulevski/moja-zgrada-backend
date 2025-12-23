<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

// ✅ Наши Event-и
use App\Events\PoolVoted;
use App\Events\PoolPublished;

// ✅ Наши Listener-и
use App\Listeners\HandlePoolVoted;
use App\Listeners\HandlePoolPublished;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        // ✅ Кога корисник ќе гласа → ќе се изврши HandlePoolVoted
        PoolVoted::class => [
            HandlePoolVoted::class,
        ],

        // ✅ Кога админ ќе креира/објави гласање → HandlePoolPublished
        PoolPublished::class => [
            HandlePoolPublished::class,
        ],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        //
    }

    /**
     * Should events & listeners be auto-discovered?
     */
    public function shouldDiscoverEvents(): bool
    {
        // Оставаме на false -> бидејќи ги регистрираме рачно
        return false;
    }
}
