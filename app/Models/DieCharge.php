<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class DieCharge extends Model
{
    use Auditable;

    protected $guarded = [];

    protected $casts = ['amount' => 'decimal:2', 'cost' => 'decimal:2'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function size()
    {
        return $this->belongsTo(ProductSize::class, 'product_size_id');
    }
}
