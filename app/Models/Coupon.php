<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    use Auditable;

    protected $guarded = [];

    protected $casts = ['value' => 'decimal:2', 'min_order' => 'decimal:2', 'expires_at' => 'datetime', 'is_active' => 'boolean'];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return array{0: ?string, 1: float} [error, discount] */
    public function evaluate(float $subtotal, ?string $phone = null): array
    {
        if (! $this->is_active) {
            return ['This code is not active.', 0];
        }
        if ($this->expires_at && $this->expires_at->isPast()) {
            return ['This code has expired.', 0];
        }
        if ($this->used_count >= $this->max_uses) {
            return ['This code has already been used.', 0];
        }
        if ($subtotal < (float) $this->min_order) {
            return ['Minimum order for this code is Rs '.number_format((float) $this->min_order).'.', 0];
        }
        if ($this->customer_id && $this->customer && $phone && $this->customer->phone !== $phone) {
            return ['This code belongs to another customer.', 0];
        }
        $discount = $this->type === 'percent' ? $subtotal * (float) $this->value / 100 : (float) $this->value;

        return [null, round(min($discount, $subtotal), 2)];
    }
}
