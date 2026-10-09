<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class ProductSize extends Model
{
    use Auditable;

    protected $guarded = [];

    protected $casts = ['is_default' => 'boolean', 'is_active' => 'boolean'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /** Surface metric used to compare a custom size against presets (mm²). */
    public static function metric(int $l, int $w, ?int $h, string $mode): int
    {
        return $mode === 'lw' ? $l * $w : 2 * ($l * $w + $l * ($h ?? 0) + $w * ($h ?? 0));
    }

    public function getMetricAttribute(): int
    {
        return self::metric($this->length, $this->width, $this->height, $this->product->dimension_mode);
    }
}
