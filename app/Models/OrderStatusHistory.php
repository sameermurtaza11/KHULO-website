<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;

class OrderStatusHistory extends Model
{
    protected $guarded = [];

    protected $casts = ['status' => OrderStatus::class];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
