<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class PrintAddon extends Model
{
    use Auditable;

    public const TYPES = ['none' => 'No print', 'one_colour' => '1-colour print', 'full_colour' => 'Full-colour print', 'inside' => 'Full-colour + inside print'];

    protected $guarded = [];

    protected $casts = ['price' => 'decimal:2', 'cost' => 'decimal:2'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
