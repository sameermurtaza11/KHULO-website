<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

/**
 * Phase-2 hook for SMS OTP. Until an SMS provider (Jazz/Telenor bulk SMS, Eocean, etc.) is wired in,
 * `enabled()` is false so the site only offers email magic links and the order-number login.
 */
class SmsGateway
{
    public function enabled(): bool
    {
        return (bool) config('services.sms.enabled');
    }

    public function send(string $phone, string $message): void
    {
        // Replace with the provider HTTP call. Kept as a log driver so local development works.
        Log::info("SMS to {$phone}: {$message}");
    }
}
