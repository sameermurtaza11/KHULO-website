<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    use Auditable;

    public const CATEGORIES = ['ads' => 'Ads / marketing', 'delivery' => 'Delivery / rider', 'salary' => 'Salary', 'rent' => 'Rent / utilities', 'tools' => 'Software / tools', 'samples' => 'Samples', 'other' => 'Other'];

    protected $guarded = [];

    protected $casts = ['spent_on' => 'date', 'amount' => 'decimal:2'];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
