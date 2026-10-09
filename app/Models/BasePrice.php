<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class BasePrice extends Model
{
    use Auditable;

    protected $guarded = [];

    protected $casts = ['price' => 'decimal:2', 'cost' => 'decimal:2'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function size()
    {
        return $this->belongsTo(ProductSize::class, 'product_size_id');
    }

    public function material()
    {
        return $this->belongsTo(ProductMaterial::class, 'product_material_id');
    }

    public function marginPercent(): ?float
    {
        return $this->price > 0 ? round(($this->price - $this->cost) / $this->price * 100, 1) : null;
    }
}
