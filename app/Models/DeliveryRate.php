<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class DeliveryRate extends Model
{
    use Auditable;

    protected $guarded = [];

    protected $casts = ['fee' => 'decimal:2', 'free_over' => 'decimal:2', 'same_day' => 'boolean', 'has_page' => 'boolean', 'is_active' => 'boolean'];

    public function scopeActive($q)
    {
        return $q->where('is_active', true)->orderBy('sort')->orderBy('city');
    }
}
