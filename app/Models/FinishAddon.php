<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class FinishAddon extends Model
{
    use Auditable;

    public const TYPES = ['none' => 'No lamination', 'matt' => 'Matt lamination', 'gloss' => 'Gloss lamination'];

    protected $guarded = [];

    protected $casts = ['price' => 'decimal:2', 'cost' => 'decimal:2'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
