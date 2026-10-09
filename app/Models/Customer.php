<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;

class Customer extends Authenticatable
{
    use Auditable;

    public const TAGS = ['restaurant' => 'Restaurant', 'brand' => 'Brand', 'bakery' => 'Bakery', 'reseller' => 'Reseller', 'instagram' => 'Instagram seller'];

    protected $guarded = [];

    protected $hidden = ['remember_token'];

    protected $casts = ['tags' => 'array'];

    protected static function booted(): void
    {
        static::creating(function (Customer $c) {
            $c->referral_code ??= strtoupper(Str::random(6));
        });
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function addresses()
    {
        return $this->hasMany(CustomerAddress::class);
    }

    public function artworks()
    {
        return $this->hasMany(Artwork::class)->where('kind', 'customer')->latest();
    }

    /** Normalise Pakistani mobile numbers to 03XXXXXXXXX. */
    public static function normalizePhone(string $phone): string
    {
        $d = preg_replace('/\D+/', '', $phone);
        if (str_starts_with($d, '0092')) {
            $d = substr($d, 4);
        } elseif (str_starts_with($d, '92')) {
            $d = substr($d, 2);
        }
        if (strlen($d) === 10 && str_starts_with($d, '3')) {
            $d = '0'.$d;
        }

        return $d;
    }

    public static function isValidPhone(string $phone): bool
    {
        return (bool) preg_match('/^03\d{9}$/', self::normalizePhone($phone));
    }

    /** Orders count / repeat helpers for reports. */
    public function getIsRepeatAttribute(): bool
    {
        return $this->orders()->where('status', '!=', 'cancelled')->count() > 1;
    }
}
