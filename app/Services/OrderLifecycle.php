<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Coupon;
use App\Models\Order;

/** Side-effects of an order moving through its statuses. */
class OrderLifecycle
{
    private const TEMPLATE_FOR = [
        'proof_sent' => 'proof_ready',
        'in_production' => 'in_production',
        'dispatched' => 'dispatched',
        'delivered' => 'delivered',
        'cancelled' => 'order_cancelled',
    ];

    public function __construct(private NotificationService $notify)
    {
    }

    public function statusChanged(Order $order): void
    {
        if ($key = self::TEMPLATE_FOR[$order->status->value] ?? null) {
            $this->notify->toCustomer($key, $order);
        }

        if ($order->status === OrderStatus::Delivered) {
            $this->issueRewards($order);
        }
    }

    /** Sample-kit credit code + referral reward once the order is delivered. */
    private function issueRewards(Order $order): void
    {
        if ($order->items()->where('is_sample_kit', true)->exists() && $order->customer
            && ! Coupon::where('customer_id', $order->customer_id)->where('source', 'sample_kit')->exists()) {
            $coupon = Coupon::create([
                'code' => 'SAMPLE-'.strtoupper(\Illuminate\Support\Str::random(5)),
                'type' => 'fixed', 'value' => Settings::float('sample_kit_credit', 750),
                'min_order' => Settings::float('sample_credit_min_order', 3000),
                'max_uses' => 1, 'customer_id' => $order->customer_id, 'source' => 'sample_kit',
                'expires_at' => now()->addDays(90),
            ]);
            $this->notify->toCustomer('sample_credit', $order, ['coupon_code' => $coupon->code, 'coupon_value' => rs($coupon->value), 'coupon_min' => rs($coupon->min_order)]);
        }

        if ($order->referral_code && $order->customer) {
            $referrer = \App\Models\Customer::where('referral_code', $order->referral_code)->first();
            if ($referrer && $referrer->id !== $order->customer_id
                && ! Coupon::where('source', 'referral')->where('customer_id', $referrer->id)->where('code', 'like', 'REF-'.$order->number.'%')->exists()) {
                Coupon::create([
                    'code' => 'REF-'.$order->number, 'type' => 'fixed', 'value' => Settings::float('referral_reward', 200),
                    'min_order' => Settings::float('sample_credit_min_order', 3000), 'max_uses' => 1,
                    'customer_id' => $referrer->id, 'source' => 'referral', 'expires_at' => now()->addDays(90),
                ]);
            }
        }
    }
}
