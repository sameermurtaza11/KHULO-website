<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class Settings
{
    /** key => [default, group, label, type(text|number|bool|textarea)] */
    public static function definitions(): array
    {
        return [
            // Business
            'site_name' => ['KHULO', 'business', 'Brand name', 'text'],
            'tagline' => ['Box khulo. Brand dikhao.', 'business', 'Tagline', 'text'],
            'phone' => ['0300-0000000', 'business', 'Phone (shown on site, click-to-call)', 'text'],
            'whatsapp' => ['923000000000', 'business', 'WhatsApp number (international, digits only e.g. 923001234567)', 'text'],
            'email' => ['hello@khulo.pk', 'business', 'Public email', 'text'],
            'admin_email' => ['orders@khulo.pk', 'business', 'Admin notification email', 'text'],
            'address' => ['Islamabad / Rawalpindi — add your studio address in Admin → Settings', 'business', 'Business address', 'text'],
            'hours' => ['Mon–Sat, 10am – 7pm', 'business', 'Working hours', 'text'],
            'instagram' => ['', 'business', 'Instagram URL', 'text'],
            'facebook' => ['', 'business', 'Facebook URL', 'text'],
            'google_business_url' => ['', 'business', 'Google Business Profile URL', 'text'],
            // Pricing & payments
            'advance_percent' => ['50', 'payments', 'Minimum advance for custom printed orders (%)', 'number'],
            'cod_limit' => ['5000', 'payments', 'COD limit (Rs) — max order total for COD', 'number'],
            'cod_allow_printed' => ['0', 'payments', 'Allow COD on custom printed orders', 'bool'],
            'quote_validity_days' => ['7', 'payments', 'Price / quote validity (days)', 'number'],
            'rounding' => ['5', 'payments', 'Round totals to nearest Rs (1 or 5)', 'number'],
            'tax_enabled' => ['0', 'payments', 'Add sales tax to orders', 'bool'],
            'tax_percent' => ['0', 'payments', 'Sales tax %', 'number'],
            'tax_ntn' => ['', 'payments', 'NTN / STRN (shown on invoices)', 'text'],
            'margin_target' => ['20', 'payments', 'Target gross margin % (warnings below this)', 'number'],
            'rush_percent' => ['25', 'payments', 'Rush production surcharge (%)', 'number'],
            'production_days_min' => ['5', 'payments', 'Production days (min, working days)', 'number'],
            'production_days_max' => ['7', 'payments', 'Production days (max, working days)', 'number'],
            'rush_days' => ['3', 'payments', 'Rush production days', 'number'],
            'sample_kit_price' => ['750', 'payments', 'Sample kit price (Rs)', 'number'],
            'sample_kit_credit' => ['750', 'payments', 'Sample kit credit on next order (Rs)', 'number'],
            'sample_kit_cost' => ['400', 'payments', 'Sample kit cost to you (Rs) — for margin reports', 'number'],
            'sample_credit_min_order' => ['3000', 'payments', 'Minimum order to use sample credit (Rs)', 'number'],
            'referral_discount' => ['200', 'payments', 'Referral discount for new customer (Rs)', 'number'],
            'referral_reward' => ['200', 'payments', 'Referral credit for the referrer (Rs)', 'number'],
            'bank_name' => ['Your Bank', 'payments', 'Bank name', 'text'],
            'bank_title' => ['KHULO Packaging', 'payments', 'Account title', 'text'],
            'bank_account' => ['0000-0000000000', 'payments', 'Account number', 'text'],
            'bank_iban' => ['PK00XXXX0000000000000000', 'payments', 'IBAN', 'text'],
            'raast_id' => ['03000000000', 'payments', 'Raast ID', 'text'],
            'jazzcash_number' => ['03000000000', 'payments', 'JazzCash number', 'text'],
            'jazzcash_title' => ['KHULO', 'payments', 'JazzCash account title', 'text'],
            'easypaisa_number' => ['03000000000', 'payments', 'Easypaisa number', 'text'],
            'easypaisa_title' => ['KHULO', 'payments', 'Easypaisa account title', 'text'],
            // Analytics
            'ga4_id' => ['', 'analytics', 'GA4 Measurement ID (G-XXXX)', 'text'],
            'meta_pixel_id' => ['', 'analytics', 'Meta Pixel ID', 'text'],
            'meta_capi_token' => ['', 'analytics', 'Meta Conversions API access token', 'text'],
            'clarity_id' => ['', 'analytics', 'Microsoft Clarity project ID', 'text'],
            'gsc_verification' => ['', 'analytics', 'Google Search Console verification meta content', 'text'],
        ];
    }

    public static function all(): array
    {
        return Cache::rememberForever('khulo.settings', function () {
            $defaults = collect(self::definitions())->map(fn ($d) => $d[0])->all();
            if (! Schema::hasTable('settings')) {
                return $defaults;
            }

            return array_merge($defaults, Setting::pluck('value', 'key')->map(fn ($v) => $v ?? '')->all());
        });
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return self::all()[$key] ?? $default;
    }

    public static function int(string $key, int $default = 0): int
    {
        return (int) (self::get($key, $default) ?: $default);
    }

    public static function float(string $key, float $default = 0): float
    {
        return (float) (self::get($key, $default) ?: $default);
    }

    public static function bool(string $key): bool
    {
        return (bool) (int) self::get($key, 0);
    }

    public static function set(string $key, mixed $value): void
    {
        $group = self::definitions()[$key][1] ?? 'general';
        Setting::updateOrCreate(['key' => $key], ['value' => is_bool($value) ? (int) $value : $value, 'group' => $group]);
        self::flush();
    }

    public static function flush(): void
    {
        Cache::forget('khulo.settings');
    }

    public static function whatsappLink(?string $message = null): string
    {
        $url = 'https://wa.me/'.preg_replace('/\D+/', '', (string) self::get('whatsapp'));

        return $message ? $url.'?text='.rawurlencode($message) : $url;
    }
}
