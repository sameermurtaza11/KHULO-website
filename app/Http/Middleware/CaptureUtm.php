<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Keeps first-touch campaign data in the session so orders and quotes can store source attribution. */
class CaptureUtm
{
    private const KEYS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'fbclid'];

    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethod('GET') && ! $request->expectsJson()) {
            $found = collect(self::KEYS)->mapWithKeys(fn ($k) => [$k => $request->query($k)])->filter()->map(fn ($v) => mb_substr((string) $v, 0, 120))->all();
            if ($found) {
                session(['khulo.utm' => $found + ['landing' => $request->path(), 'captured_at' => now()->toDateTimeString()]]);
            } elseif (! session()->has('khulo.utm')) {
                $ref = $request->headers->get('referer');
                $host = $ref ? parse_url($ref, PHP_URL_HOST) : null;
                if ($host && $host !== $request->getHost()) {
                    session(['khulo.utm' => ['utm_source' => $host, 'utm_medium' => 'referral', 'landing' => $request->path(), 'captured_at' => now()->toDateTimeString()]]);
                }
            }
        }

        return $next($request);
    }
}
