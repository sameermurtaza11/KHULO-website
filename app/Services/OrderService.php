<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Jobs\SendMetaEvent;
use App\Models\Artwork;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\DeliveryRate;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Quote;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(
        private CartService $cart,
        private NotificationService $notify,
        private PricingEngine $engine,
    ) {
    }

    /**
     * Turn the session cart into an order.
     *
     * @param  array{name:string, phone:string, email:?string, city:string, address:string, notes:?string, payment_method:string}  $data
     */
    public function placeFromCart(array $data, array $utm = [], string $locale = 'en'): Order
    {
        $this->cart->setCity($data['city']);
        $lines = $this->cart->lines();
        if (! $lines) {
            throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
        }
        $phone = Customer::normalizePhone($data['phone']);
        $customer = Customer::where('phone', $phone)->first();

        // Referral only counts for brand-new customers using someone else's code.
        $raw = $this->cart->raw();
        if (! empty($raw['referral'])) {
            $own = $customer && $customer->referral_code === $raw['referral'];
            if ($own || ($customer && $customer->orders()->exists())) {
                $this->cart->setCoupon($raw['coupon'], null);
            }
        }
        $raw = $this->cart->raw();
        $totals = $this->cart->totals($lines);

        // Coupon ownership check needs the phone, so re-evaluate here.
        $coupon = null;
        if (! empty($raw['coupon'])) {
            $coupon = Coupon::where('code', $raw['coupon'])->first();
            if ($coupon) {
                [$err] = $coupon->evaluate($totals['goods_total'], $phone);
                if ($err) {
                    throw ValidationException::withMessages(['coupon' => $err]);
                }
            }
        }
        if ($totals['coupon_error']) {
            throw ValidationException::withMessages(['coupon' => $totals['coupon_error']]);
        }

        $method = $data['payment_method'];
        if (! isset($totals['payment_options'][$method])) {
            throw ValidationException::withMessages(['payment_method' => 'That payment method is not available for this order. Please choose another.']);
        }
        if ($totals['delivery_fee'] === null) {
            throw ValidationException::withMessages(['city' => 'Please choose your city.']);
        }

        $percent = $totals['payment_options'][$method]['advance_percent'];
        $order = DB::transaction(function () use ($data, $lines, $totals, $phone, $customer, $raw, $method, $percent, $utm, $locale, $coupon) {
            $customer = $this->upsertCustomer($customer, $data, $phone);

            $order = Order::create([
                'customer_id' => $customer->id, 'status' => 'received',
                'name' => $data['name'], 'phone' => $phone, 'email' => $data['email'] ?: null, 'city' => $totals['city']->city,
                'address' => $data['address'], 'notes' => $data['notes'] ?? null, 'payment_method' => $method,
                'items_total' => $totals['items_total'], 'die_total' => $totals['die_total'], 'addons_total' => $totals['addons_total'],
                'delivery_fee' => $totals['delivery_fee'], 'discount_total' => $totals['discount'], 'tax_total' => $totals['tax'], 'total' => $totals['total'],
                'advance_percent' => $percent, 'advance_required' => $percent ? $this->cart->advanceFor($totals['total'], $percent) : 0,
                'cost_total' => $totals['cost_total'], 'coupon_code' => $coupon?->code, 'referral_code' => $raw['referral'] ?? null,
                'is_rush' => $totals['rush'], 'has_custom_print' => $totals['has_printed'], 'utm' => $utm ?: null, 'locale' => $locale,
                'expected_ship_date' => now()->addDays(Settings::int('production_days_max', 7))->toDateString(),
            ]);

            foreach ($lines as $l) {
                $item = $order->items()->create([
                    'product_id' => $l['product']?->id, 'product_name' => $l['name'], 'config' => $l['config'], 'qty' => $l['qty'],
                    'unit_price' => $l['unit_price'], 'line_total' => $l['line_total'], 'die_charge' => $l['die_charge'],
                    'addons_total' => $l['addons_total'], 'cost_total' => $l['cost_total'],
                    'artwork_mode' => $l['artwork'] ? 'upload' : 'later', 'is_printed' => $l['is_printed'], 'is_sample_kit' => $l['kind'] === 'sample',
                ]);
                if ($l['artwork']) {
                    $this->attachCartArtwork($order, $item, $customer, $l['artwork']);
                }
            }

            if ($order->advance_required > 0) {
                $order->payments()->create(['type' => 'advance', 'method' => $method, 'amount' => $order->advance_required, 'status' => 'pending']);
            } elseif ($method === 'cod') {
                $order->payments()->create(['type' => 'cod', 'method' => 'cod', 'amount' => $order->total, 'status' => 'pending']);
            }

            if ($coupon) {
                $lockedCoupon = Coupon::whereKey($coupon->id)->lockForUpdate()->first();
                if (! $lockedCoupon) {
                    throw ValidationException::withMessages(['coupon' => 'This code is no longer available.']);
                }
                [$couponError] = $lockedCoupon->evaluate($totals['goods_total'], $phone);
                if ($couponError) {
                    throw ValidationException::withMessages(['coupon' => $couponError]);
                }
                $lockedCoupon->increment('used_count');
            }
            if ($order->items()->where('artwork_mode', 'upload')->exists()) {
                $order->setStatus(\App\Enums\OrderStatus::ArtworkReview, 'Artwork uploaded with order');
            }

            return $order;
        });

        $this->cart->clear();
        $this->afterPlaced($order);

        return $order->fresh();
    }

    /** Admin-quoted RFQ accepted by the customer → order with an advance invoice. */
    public function fromQuote(Quote $quote, string $address, ?string $city = null, ?string $method = 'bank'): Order
    {
        $order = DB::transaction(function () use ($quote, $address, $city, $method) {
            $quote = Quote::whereKey($quote->id)->lockForUpdate()->firstOrFail();
            abort_unless($quote->source === 'rfq' && $quote->status === 'quoted' && ! $quote->isExpired() && ! $quote->order_id, 403, 'This quote can no longer be accepted online. Please contact us.');

            $lines = collect($quote->quote_lines ?: [])->filter(fn ($l) => ! empty($l['description']));
            $total = (float) ($quote->quoted_total ?? $lines->sum('total'));
            abort_if($total <= 0, 422, 'This quote has no price yet.');
            $phone = Customer::normalizePhone($quote->phone ?? '');
            $customer = $this->upsertCustomer(Customer::where('phone', $phone)->first(), ['name' => $quote->name, 'email' => $quote->email, 'city' => $city ?? $quote->city], $phone);

            $tax = Settings::bool('tax_enabled') ? round($total * Settings::float('tax_percent') / 100) : 0;
            $pct = Settings::int('advance_percent', 50);
            $order = Order::create([
                'customer_id' => $customer->id, 'quote_id' => $quote->id, 'status' => 'received',
                'name' => $quote->name, 'phone' => $phone, 'email' => $quote->email, 'city' => $city ?? $quote->city ?? '—',
                'address' => $address, 'notes' => $quote->notes, 'payment_method' => $method ?: 'bank',
                'items_total' => $total, 'tax_total' => $tax, 'total' => $total + $tax,
                'advance_percent' => $pct, 'advance_required' => $this->cart->advanceFor($total + $tax, $pct),
                'has_custom_print' => true, 'utm' => $quote->utm,
                'expected_ship_date' => $quote->deadline?->toDateString() ?? now()->addDays(Settings::int('production_days_max', 7))->toDateString(),
            ]);
            if ($lines->isEmpty()) {
                $lines = collect([['description' => $quote->product_label ?: 'Custom packaging', 'qty' => $quote->quantity ?: 1, 'total' => $total]]);
            }
            foreach ($lines as $l) {
                $qty = max(1, (int) ($l['qty'] ?? 1));
                $order->items()->create([
                    'product_name' => $l['description'], 'config' => ['quote_line' => true, 'size_label' => $l['description']], 'qty' => $qty,
                    'unit_price' => round(($l['total'] ?? 0) / $qty, 2), 'line_total' => $l['total'] ?? 0, 'artwork_mode' => 'later', 'is_printed' => true,
                ]);
            }
            $order->payments()->create(['type' => 'advance', 'method' => $method ?: 'bank', 'amount' => $order->advance_required, 'status' => 'pending']);
            $quote->update(['status' => 'accepted', 'accepted_at' => now(), 'order_id' => $order->id]);

            return $order;
        });

        $this->afterPlaced($order);

        return $order;
    }

    public function attachProofUpload(Order $order, Payment $payment, ?string $txn, ?array $file): Payment
    {
        $payment->update(array_filter([
            'txn_id' => $txn,
            'screenshot_path' => $file['path'] ?? null,
            'status' => 'pending',
        ], fn ($v) => $v !== null));
        $this->notify->toAdmin("Payment proof uploaded — {$order->number}", "{$order->name} submitted a payment proof of ".rs($payment->amount).' via '.$order->payment_method->label().'.', url('/admin/orders/'.$order->id.'/edit'));

        return $payment;
    }

    /** Re-add the items of a past order to the cart (one-click reorder). */
    public function reorder(Order $order): int
    {
        $added = 0;
        foreach ($order->items as $item) {
            if ($item->is_sample_kit) {
                $this->cart->addSampleKit();
                $added++;

                continue;
            }
            $product = $item->product;
            if (! $product || ! $product->is_active || empty($item->config['size'])) {
                continue;
            }
            $input = [
                'size' => $item->config['size'], 'custom' => $item->config['custom'] ?? null, 'material' => $item->config['material'],
                'print' => $item->config['print'] ?? 'none', 'finish' => $item->config['finish'] ?? 'none', 'qty' => $item->qty,
                'addons' => $item->config['addons'] ?? [], 'rush' => false,
            ];
            if ($this->engine->quote($product, $input)['ok']) {
                $id = $this->cart->addCustom($product, $input);
                // Re-use the artwork the customer already supplied.
                $art = $item->artworks()->where('kind', 'customer')->latest()->first();
                if ($art && Storage::disk('local')->exists($art->path)) {
                    $copy = 'artwork-tmp/'.session()->getId().'/'.basename($art->path);
                    Storage::disk('local')->copy($art->path, $copy);
                    $this->cart->setArtwork($id, 'upload', ['path' => $copy, 'original_name' => $art->original_name, 'mime' => $art->mime, 'size' => $art->size]);
                }
                $added++;
            }
        }
        if ($order->city) {
            $this->cart->setCity(DeliveryRate::where('city', $order->city)->value('slug'));
        }

        return $added;
    }

    private function upsertCustomer(?Customer $customer, array $data, string $phone): Customer
    {
        if ($customer) {
            $customer->fill(array_filter(['name' => $data['name'] ?? null, 'email' => $data['email'] ?? null, 'city' => $data['city'] ?? null]))->save();

            return $customer;
        }

        return Customer::create(['name' => $data['name'], 'phone' => $phone, 'email' => $data['email'] ?? null, 'city' => $data['city'] ?? null]);
    }

    private function attachCartArtwork(Order $order, OrderItem $item, Customer $customer, array $file): void
    {
        if (! Storage::disk('local')->exists($file['path'])) {
            return;
        }
        $dest = 'artwork/'.$order->number.'/'.basename($file['path']);
        Storage::disk('local')->move($file['path'], $dest);
        Artwork::create([
            'order_id' => $order->id, 'order_item_id' => $item->id, 'customer_id' => $customer->id, 'kind' => 'customer', 'version' => 1,
            'path' => $dest, 'original_name' => $file['original_name'], 'mime' => $file['mime'], 'size' => $file['size'], 'status' => 'pending',
        ]);
    }

    private function afterPlaced(Order $order): void
    {
        $this->notify->toCustomer('order_confirmation', $order);
        $this->notify->toAdmin("New order {$order->number}", "{$order->name} ({$order->city}) — ".rs($order->total).' via '.$order->payment_method->label(), url('/admin/orders/'.$order->id.'/edit'));
        if (Settings::get('meta_capi_token') && Settings::get('meta_pixel_id')) {
            SendMetaEvent::dispatch('Purchase', ['value' => (float) $order->total, 'currency' => 'PKR', 'order_id' => $order->number], request()?->ip(), request()?->userAgent(), $order->phone, $order->email, url()->current());
        }
    }
}
