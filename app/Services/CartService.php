<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\DeliveryRate;
use App\Models\Product;
use Illuminate\Support\Str;

/**
 * Session cart. Prices are always re-computed from the admin price tables when the
 * cart is read, so a stale cart can never carry an old (cheaper) price into an order.
 */
class CartService
{
    private const KEY = 'khulo.cart';

    public function __construct(private PricingEngine $engine)
    {
    }

    public function raw(): array
    {
        return session(self::KEY, ['items' => [], 'city' => null, 'coupon' => null, 'referral' => null]);
    }

    private function save(array $cart): void
    {
        session([self::KEY => $cart]);
    }

    public function count(): int
    {
        return count($this->raw()['items']);
    }

    public function clear(): void
    {
        session()->forget(self::KEY);
    }

    public function addCustom(Product $p, array $input): string
    {
        $q = $this->engine->quote($p, $input);
        abort_unless($q['ok'], 422, $q['errors'][0] ?? 'This configuration needs a manual quote.');
        $cart = $this->raw();
        $id = (string) Str::uuid();
        $cart['items'][$id] = [
            'id' => $id, 'kind' => 'custom', 'product_id' => $p->id,
            'input' => array_merge($input, ['city' => null]),
            'artwork_mode' => 'later', 'artwork' => null,
        ];
        if (! empty($input['city'])) {
            $cart['city'] ??= $input['city'];
        }
        $this->save($cart);

        return $id;
    }

    public function addSampleKit(): string
    {
        $cart = $this->raw();
        foreach ($cart['items'] as $it) {
            if ($it['kind'] === 'sample') {
                return $it['id'];
            }
        }
        $id = (string) Str::uuid();
        $cart['items'][$id] = ['id' => $id, 'kind' => 'sample', 'product_id' => null, 'input' => [], 'artwork_mode' => 'later', 'artwork' => null];
        $this->save($cart);

        return $id;
    }

    public function remove(string $id): void
    {
        $cart = $this->raw();
        if (isset($cart['items'][$id]['artwork']['path'])) {
            @unlink(storage_path('app/private/'.$cart['items'][$id]['artwork']['path']));
        }
        unset($cart['items'][$id]);
        $this->save($cart);
    }

    public function updateQty(string $id, int $qty): void
    {
        $cart = $this->raw();
        if (isset($cart['items'][$id]) && $cart['items'][$id]['kind'] === 'custom') {
            $cart['items'][$id]['input']['qty'] = max(1, min(PricingEngine::MAX_QTY, $qty));
            $this->save($cart);
        }
    }

    public function setArtwork(string $id, string $mode, ?array $file = null): void
    {
        $cart = $this->raw();
        if (! isset($cart['items'][$id])) {
            return;
        }
        $cart['items'][$id]['artwork_mode'] = $mode;
        if ($file) {
            $cart['items'][$id]['artwork'] = $file;
        } elseif ($mode !== 'upload') {
            $cart['items'][$id]['artwork'] = null;
        }
        $this->save($cart);
    }

    public function setCity(?string $slug): void
    {
        $cart = $this->raw();
        $cart['city'] = $slug;
        $this->save($cart);
    }

    public function setCoupon(?string $code, ?string $referral = null): void
    {
        $cart = $this->raw();
        $cart['coupon'] = $code ? strtoupper(trim($code)) : null;
        $cart['referral'] = $referral ? strtoupper(trim($referral)) : null;
        $this->save($cart);
    }

    /** Re-price every line. Lines that can no longer be priced are dropped with a notice. */
    public function lines(): array
    {
        $cart = $this->raw();
        $lines = [];
        foreach ($cart['items'] as $id => $it) {
            if ($it['kind'] === 'sample') {
                $price = Settings::float('sample_kit_price', 750);
                $lines[] = [
                    'id' => $id, 'kind' => 'sample', 'product' => null, 'name' => 'KHULO Sample Kit', 'summary' => 'Sample mailer, courier bag, paper bag, stickers & material swatches',
                    'qty' => 1, 'unit_price' => $price, 'line_total' => $price, 'die_charge' => 0, 'addons_total' => 0, 'cost_total' => Settings::float('sample_kit_cost', 400),
                    'is_printed' => false, 'config' => ['sample_kit' => true], 'artwork_mode' => 'later', 'artwork' => null, 'rush' => false, 'quote' => null,
                ];

                continue;
            }
            $p = Product::find($it['product_id']);
            if (! $p || ! $p->is_active) {
                continue;
            }
            $q = $this->engine->quote($p, array_merge($it['input'], ['city' => null]));
            if (! $q['ok']) {
                continue;
            }
            $lines[] = [
                'id' => $id, 'kind' => 'custom', 'product' => $p, 'name' => $p->name,
                'summary' => collect([$q['config']['size_label'], $q['config']['material_label'], $q['config']['print_label'], $q['config']['finish'] !== 'none' ? $q['config']['finish_label'] : null])->filter()->implode(' · ')
                    .($q['config']['addon_labels'] ? ' · + '.implode(', ', $q['config']['addon_labels']) : '').($q['rush'] ? ' · Rush' : ''),
                'qty' => $q['qty'], 'unit_price' => $q['unit_price'], 'line_total' => $q['items_total'], 'die_charge' => $q['die_charge'],
                'addons_total' => $q['addons_total'], 'cost_total' => $q['internal']['cost_total'], 'is_printed' => $q['is_printed'],
                'config' => $q['config'], 'artwork_mode' => $it['artwork_mode'], 'artwork' => $it['artwork'], 'rush' => $q['rush'], 'quote' => $q,
            ];
        }

        return $lines;
    }

    /** Full totals incl. delivery, coupon, tax and the payment rules. */
    public function totals(?array $lines = null): array
    {
        $lines ??= $this->lines();
        $cart = $this->raw();

        $items = array_sum(array_column($lines, 'line_total'));
        $die = array_sum(array_column($lines, 'die_charge'));
        $addons = array_sum(array_column($lines, 'addons_total'));
        $goods = $items + $die + $addons;
        $cost = array_sum(array_column($lines, 'cost_total'));
        $printed = collect($lines)->contains(fn ($l) => $l['is_printed']);

        $rate = $cart['city'] ? DeliveryRate::where('slug', $cart['city'])->first() : null;
        $delivery = null;
        $free = false;
        if ($rate) {
            $free = $rate->free_over && $goods >= (float) $rate->free_over;
            $delivery = $free ? 0.0 : (float) $rate->fee;
        }

        [$discount, $couponError, $couponLabel] = $this->discount($goods, $cart);

        $taxable = max(0, $goods - $discount) + ($delivery ?? 0);
        $tax = Settings::bool('tax_enabled') ? round($taxable * Settings::float('tax_percent') / 100) : 0.0;
        $total = $taxable + $tax;

        return [
            'items_total' => $items, 'die_total' => $die, 'addons_total' => $addons, 'goods_total' => $goods,
            'delivery_fee' => $delivery, 'delivery_free' => $free, 'city' => $rate,
            'discount' => $discount, 'coupon_error' => $couponError, 'coupon_label' => $couponLabel,
            'tax' => $tax, 'total' => $total, 'cost_total' => $cost, 'has_printed' => $printed,
            'rush' => collect($lines)->contains(fn ($l) => $l['rush']),
            'payment_options' => $this->paymentOptions($total, $printed),
        ];
    }

    /** @return array<string, array{label:string, advance_percent:int, note:string}> */
    public function paymentOptions(float $total, bool $printed): array
    {
        $out = [];
        $codOk = $total <= Settings::float('cod_limit', 5000) && (! $printed || Settings::bool('cod_allow_printed'));
        if ($codOk) {
            $out['cod'] = ['label' => PaymentMethod::Cod->label(), 'advance_percent' => 0, 'note' => 'Pay the rider when your order arrives.'];
        }
        $pct = $printed ? Settings::int('advance_percent', 50) : 100;
        foreach ([PaymentMethod::Bank, PaymentMethod::Raast, PaymentMethod::Jazzcash, PaymentMethod::Easypaisa] as $m) {
            $out[$m->value] = [
                'label' => $m->label(), 'advance_percent' => $pct,
                'note' => $printed ? "Pay {$pct}% advance now, balance before dispatch." : 'Pay in full now.',
            ];
        }

        return $out;
    }

    public function advanceFor(float $total, int $percent): float
    {
        return $percent >= 100 ? $total : ceil($total * $percent / 100 / 5) * 5;
    }

    /** @return array{0: float, 1: ?string, 2: ?string} */
    private function discount(float $goods, array $cart): array
    {
        $discount = 0.0;
        $error = null;
        $label = null;
        $phone = null;

        if (! empty($cart['coupon'])) {
            $coupon = Coupon::where('code', $cart['coupon'])->first();
            if (! $coupon) {
                $error = 'We could not find that code.';
            } else {
                [$error, $d] = $coupon->evaluate($goods, $phone);
                if (! $error) {
                    $discount += $d;
                    $label = $coupon->code;
                }
            }
        }
        if (! empty($cart['referral']) && ! $error) {
            $ref = Customer::where('referral_code', $cart['referral'])->first();
            if ($ref) {
                $discount += min(Settings::float('referral_discount', 200), max(0, $goods - $discount));
                $label = trim(($label ? $label.' + ' : '').'Referral '.$ref->referral_code);
            } else {
                $error = 'We could not find that referral code.';
            }
        }

        return [$discount, $error, $label];
    }
}
