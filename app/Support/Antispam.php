<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

/** Invisible spam protection: honeypot + minimum-fill-time + Cloudflare Turnstile when configured. */
class Antispam
{
    public static function token(): string
    {
        return Crypt::encryptString((string) time());
    }

    public static function validate(Request $request): void
    {
        if (filled($request->input('website'))) { // honeypot
            throw ValidationException::withMessages(['spam' => 'Could not submit this form.']);
        }

        if (! app()->environment('testing')) {
            try {
                $t = (int) Crypt::decryptString((string) $request->input('_t'));
            } catch (\Throwable) {
                $t = 0;
            }
            if ($t === 0 || time() - $t < 2) {
                throw ValidationException::withMessages(['spam' => 'Please wait a second and try again.']);
            }
        }

        $secret = config('khulo.turnstile.secret');
        if ($secret) {
            $resp = Http::asForm()->timeout(8)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'secret' => $secret, 'response' => $request->input('cf-turnstile-response'), 'remoteip' => $request->ip(),
            ]);
            if (! $resp->json('success')) {
                throw ValidationException::withMessages(['spam' => 'Verification failed. Please refresh and try again.']);
            }
        }
    }
}
