<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    protected $guarded = [];

    protected $casts = ['has_permission' => 'boolean', 'is_active' => 'boolean'];

    public function scopeLive($q)
    {
        return $q->where('is_active', true)->where('has_permission', true)->orderBy('sort');
    }
}
