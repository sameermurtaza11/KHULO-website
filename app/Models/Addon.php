<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class Addon extends Model
{
    use Auditable;

    protected $guarded = [];

    protected $casts = ['price' => 'decimal:2', 'cost' => 'decimal:2', 'per_unit' => 'boolean', 'product_ids' => 'array', 'is_active' => 'boolean'];

    public function scopeForProduct($q, Product $p)
    {
        return $q->where('is_active', true)->orderBy('sort')->get()
            ->filter(fn ($a) => empty($a->product_ids) || in_array($p->id, $a->product_ids));
    }
}
