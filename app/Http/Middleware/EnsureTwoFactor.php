<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Admin panel gate: every staff user must pass a TOTP challenge (or be enrolled first). */
class EnsureTwoFactor
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (! $user || ! config('khulo.require_2fa')) {
            return $next($request);
        }
        if ((int) session('khulo.2fa') === (int) $user->id) {
            return $next($request);
        }

        return redirect()->route($user->hasTwoFactor() ? 'admin.2fa.challenge' : 'admin.2fa.setup');
    }
}
