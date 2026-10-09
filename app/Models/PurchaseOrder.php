<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class PurchaseOrder extends Model
{
    use Auditable;

    public const STATUSES = ['draft' => 'Draft', 'sent' => 'Sent to supplier', 'in_production' => 'In production', 'received' => 'Received', 'cancelled' => 'Cancelled'];

    protected $guarded = [];

    protected $casts = ['cost' => 'decimal:2', 'expected_date' => 'date', 'received_at' => 'datetime'];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }
}
