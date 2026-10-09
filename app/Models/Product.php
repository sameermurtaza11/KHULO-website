<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use Auditable;

    protected $guarded = [];

    protected $casts = [
        'gallery' => 'array', 'specs' => 'array', 'use_cases' => 'array', 'qty_options' => 'array',
        'custom_limits' => 'array', 'allow_custom_size' => 'boolean', 'allow_rush' => 'boolean',
        'is_active' => 'boolean', 'from_price' => 'decimal:2',
    ];

    public function sizes(): HasMany
    {
        return $this->hasMany(ProductSize::class)->orderBy('sort')->orderBy('id');
    }

    public function materials(): HasMany
    {
        return $this->hasMany(ProductMaterial::class)->orderBy('sort')->orderBy('id');
    }

    public function basePrices(): HasMany
    {
        return $this->hasMany(BasePrice::class);
    }

    public function printAddons(): HasMany
    {
        return $this->hasMany(PrintAddon::class);
    }

    public function finishAddons(): HasMany
    {
        return $this->hasMany(FinishAddon::class);
    }

    public function dieCharges(): HasMany
    {
        return $this->hasMany(DieCharge::class);
    }

    public function faqs(): HasMany
    {
        return $this->hasMany(Faq::class)->where('is_active', true)->orderBy('sort');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class)->where('status', 'approved');
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true)->orderBy('sort');
    }

    public function isSampleKit(): bool
    {
        return $this->type === 'sample_kit';
    }

    public function url(): string
    {
        return $this->isSampleKit() ? route('sample-kit') : url('/'.$this->slug);
    }

    public function dimensionLabel(ProductSize $s): string
    {
        if ($s->width >= 10000) { // roll goods, e.g. tape: width stored in mm of roll length
            return $s->length.' mm × '.($s->width / 1000).' m';
        }

        return $this->dimension_mode === 'lw' ? "{$s->length}×{$s->width} mm" : "{$s->length}×{$s->width}×{$s->height} mm";
    }
}
