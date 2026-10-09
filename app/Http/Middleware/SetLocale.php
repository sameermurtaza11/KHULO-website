<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        $loc = session('locale', 'en');
        app()->setLocale(array_key_exists($loc, config('khulo.locales')) ? $loc : 'en');

        return $next($request);
    }
}
