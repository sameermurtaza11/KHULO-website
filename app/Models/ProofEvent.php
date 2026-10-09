<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProofEvent extends Model
{
    protected $guarded = [];

    public function artwork()
    {
        return $this->belongsTo(Artwork::class);
    }
}
