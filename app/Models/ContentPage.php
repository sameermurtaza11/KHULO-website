<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class ContentPage extends Model
{
    use Auditable;

    protected $guarded = [];

    protected $casts = ['faqs' => 'array', 'is_active' => 'boolean'];
}
