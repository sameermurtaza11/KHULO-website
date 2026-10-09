<?php

use App\Services\Settings;

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return Settings::get($key, $default);
    }
}

if (! function_exists('rs')) {
    /** Format an amount as "Rs 1,250". */
    function rs(float|int|string|null $amount, int $decimals = 0): string
    {
        return 'Rs '.number_format((float) $amount, $decimals);
    }
}

if (! function_exists('wa_link')) {
    function wa_link(?string $message = null): string
    {
        return Settings::whatsappLink($message);
    }
}
