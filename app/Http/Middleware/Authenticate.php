<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;

class Authenticate extends Middleware
{
    protected function redirectTo($request)
    {
        // 🔹 Ако е API повик → не редиректирај на /login
        if ($request->expectsJson() || $request->is('api/*')) {
            return null;
        }
    
        // 🔹 За web рутите, ако постојат
        return null;
    }
    
}
