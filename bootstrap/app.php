<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {

        /*
        |--------------------------------------------------------------------------
        | 🌐 GLOBAL MIDDLEWARE
        |--------------------------------------------------------------------------
        | Овие middleware работат на СЕКОЕ барање.
        | Тука се додава CORS, proxies, trim strings и заштитни слоеви.
        */

        $middleware->use([
            // CORS хендлер (config/cors.php)
            \Illuminate\Http\Middleware\HandleCors::class,

            // Прокси / load balancers
            \Illuminate\Http\Middleware\TrustProxies::class,

            // Ограничување на големина на request body
            \Illuminate\Foundation\Http\Middleware\ValidatePostSize::class,

            // Maintenance mode
            \Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance::class,

            // Trim input strings
            \Illuminate\Foundation\Http\Middleware\TrimStrings::class,

            // Претвора празни стрингови во null
            \Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull::class,
        ]);

        /*
        |--------------------------------------------------------------------------
        | 🔗 MIDDLEWARE ALIASES
        |--------------------------------------------------------------------------
        | Овозможува користење на кратки имиња:
        | Пр. 'throttle:60,1' или 'auth'
        */

        $middleware->alias([
            'auth' => \App\Http\Middleware\Authenticate::class,
            'throttle' => \Illuminate\Routing\Middleware\ThrottleRequests::class,
        ]);

        /*
        |--------------------------------------------------------------------------
        | 🌐 WEB GROUP
        |--------------------------------------------------------------------------
        | Се користи за веб рути со CSRF и сесии.
        | Го оставам идентично како твојата верзија.
        */

        $middleware->group('web', [
            \Illuminate\Cookie\Middleware\EncryptCookies::class,
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            \Illuminate\Session\Middleware\StartSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
            \App\Http\Middleware\VerifyCsrfToken::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ]);

        /*
        |--------------------------------------------------------------------------
        | 🛰️ API GROUP
        |--------------------------------------------------------------------------
        | Без CSRF, со throttle (rate limiting на API повици).
        | Овде го додаваме throttle:60,1
        */

        $middleware->group('api', [
            'throttle:60,1',
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    ->create();
