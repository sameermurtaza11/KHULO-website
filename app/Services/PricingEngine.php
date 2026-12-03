<?php

namespace App\Services;

use App\Models\Addon;
use App\Models\DeliveryRate;
use App\Models\DieCharge;
use App\Models\FinishAddon;
use App\Models\PrintAddon;
use App\Models\Product;
use App\Models\ProductMaterial;
use App\Models\ProductSize;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * total = (base + print + finish) × qty + die_charge + addons + delivery (+ tax)
 *
 * Every tier lookup is driven by admin-editable tables; cost prices are carried in
 * the `internal` key and must never be sent to the browser.
 */
class PricingEngine
{
    public const MAX_QTY = 100000;

    /** Data needed to render the configurator (no prices, no costs). */
    public function options(Product $p): array
    {
        $p->loadMissing(['sizes' => fn ($q) => $q->where('is_active', true), 'materials' => fn ($q) => $q->where('is_active', true)]);

        $prints = $this->availableTypes($p->printAddons()->get(), PrintAddon::TYPES);
        $finishes = $this->availableTypes($p->finishAddons()->get(), FinishAddon::TYPES);

        return [
            'sizes' => $p->sizes->map(fn (ProductSize $s) => [
                'id' => $s->id, 'label' => $s->label, 'dims' => $p->dimensionLabel($s), 'default' => $s->is_default,
            ])->values()->all(),
            'materials' => $p->materials->map(fn (ProductMaterial $m) => [
                'id' => $m->id, 'name' => $m->name, 'swatch' => $m->swatch, 'spec' => $m->spec, 'default' => $m->is_default,
            ])->values()->all(),
            'prints' => $prints,
            'finishes' => $finishes,
            'addons' => Addon::forProduct($p)->map(fn ($a) => [
                'slug' => $a->slug, 'name' => $a->name, 'description' => $a->description,
            ])->values()->all(),
            'qty_options' => $p->qty_options ?: [100, 250, 500, 1000],
            'moq' => $p->moq,
            'dimension_mode' => $p->dimension_mode,
            'allow_custom_size' => $p->allow_custom_size,
            'custom_limits' => $p->custom_limits,
            'allow_rush' => $p->allow_rush,
            'rush_percent' => Settings::int('rush_percent', 25),
            'cities' => DeliveryRate::active()->get(['city', 'slug'])->all(),
        ];
    }

    public function defaults(Product $p): array
    {
        $p->loadMissing(['sizes', 'materials']);
        $size = $p->sizes->firstWhere('is_default', true) ?? $p->sizes->first();
        $material = $p->materials->firstWhere('is_default', true) ?? $p->materials->first();
        $qtys = $p->qty_options ?: [100, 250, 500, 1000];

        return [
            'size' => $size?->id,
            'custom' => ['length' => null, 'width' => null, 'height' => null],
            'material' => $material?->id,
            'print' => $this->defaultPrint($p),
            'finish' => 'none',
            'qty' => $qtys[min(1, count($qtys) - 1)],
            'addons' => [],
            'city' => null,
            'rush' => false,
        ];
    }

    private function defaultPrint(Product $p): string
    {
        $types = $p->printAddons()->pluck('type')->unique();

        return $types->contains('full_colour') ? 'full_colour' : ($types->first() ?? 'none');
    }

    public function quote(Product $p, array $in): array
    {
        $in = array_merge($this->defaults($p), $in);
        $errors = [];
        $manual = false;
        $qty = (int) ($in['qty'] ?? 0);

        if ($qty < $p->moq) {
            $errors[] = "Minimum order for this product is {$p->moq} pcs.";
        }
        if ($qty > self::MAX_QTY) {
            $errors[] = 'For this quantity please use “Get a quote” — we will price it by hand.';
            $manual = true;
        }

        $p->loadMissing(['sizes', 'materials']);
        $prices = $p->basePrices()->get();
        $printRows = $p->printAddons()->get();
        $finishRows = $p->finishAddons()->get();

        // --- size -------------------------------------------------------
        $custom = null;
        $size = null;
        $sizeNote = null;
        if (($in['size'] ?? null) === 'custom') {
            [$size, $custom, $manual2, $sizeNote, $err] = $this->resolveCustomSize($p, $in['custom'] ?? [], $prices);
            $manual = $manual || $manual2;
            if ($err) {
                $errors[] = $err;
            }
        } else {
            $size = $p->sizes->firstWhere('id', (int) ($in['size'] ?? 0));
            if (! $size) {
                $errors[] = 'Please choose a size.';
            }
        }

        $material = $p->materials->firstWhere('id', (int) ($in['material'] ?? 0));
        if (! $material) {
            $errors[] = 'Please choose a material.';
        }

        $print = (string) ($in['print'] ?? 'none');
        $finish = (string) ($in['finish'] ?? 'none');

        $result = [
            'ok' => false, 'manual_quote' => $manual, 'errors' => [], 'size_note' => $sizeNote,
            'qty' => $qty,
        ];

        if ($errors || ! $size || ! $material) {
            $result['errors'] = $errors;
            $result['manual_quote'] = $manual;

            return $result;
        }

        // --- unit price ------------------------------------------------
        $baseRows = $prices->where('product_size_id', $size->id)->where('product_material_id', $material->id);
        if ($baseRows->isEmpty()) {
            $result['errors'] = ['This size and material combination is not in our price list yet — please request a quote.'];
            $result['manual_quote'] = true;

            return $result;
        }

        $rush = (bool) ($in['rush'] ?? false) && $p->allow_rush;
        $rushPct = $rush ? Settings::float('rush_percent', 25) : 0;

        $calc = $this->unitFor($baseRows, $printRows, $finishRows, $print, $finish, $qty);
        if (isset($calc['error'])) {
            $result['errors'] = [$calc['error']];
            $result['manual_quote'] = true;

            return $result;
        }
        if (! empty($in['city']) && ! DeliveryRate::active()->where('slug', $in['city'])->exists()) {
            $result['errors'] = ['Please choose an available delivery city.'];

            return $result;
        }

        $unitRaw = $calc['unit'] * (1 + $rushPct / 100);
        $itemsTotal = $this->roundTo($unitRaw * $qty);
        $unitDisplay = round($itemsTotal / max(1, $qty), 2);
        $costItems = $calc['cost'] * $qty;

        // --- die charge ------------------------------------------------
        $die = $p->dieCharges()->get();
        $dieRow = $custom ? ($die->firstWhere('product_size_id', null) ?? $die->firstWhere('product_size_id', $size->id))
            : $die->firstWhere('product_size_id', $size->id);
        $dieCharge = $this->roundTo((float) ($dieRow?->amount ?? 0));
        $dieCost = (float) ($dieRow?->cost ?? 0);

        // --- add-ons ---------------------------------------------------
        $selected = collect($in['addons'] ?? [])->filter()->keys()->all();
        if (array_is_list($in['addons'] ?? [])) {
            $selected = $in['addons'];
        }
        $addonLines = [];
        $addonsTotal = 0;
        $addonsCost = 0;
        foreach (Addon::forProduct($p) as $a) {
            if (! in_array($a->slug, $selected, true)) {
                continue;
            }
            $line = (float) $a->price * ($a->per_unit ? $qty : 1);
            $addonsTotal += $line;
            $addonsCost += (float) $a->cost * ($a->per_unit ? $qty : 1);
            $addonLines[] = ['slug' => $a->slug, 'name' => $a->name, 'total' => $this->roundTo($line)];
        }
        $addonsTotal = $this->roundTo($addonsTotal);

        // --- delivery --------------------------------------------------
        $rate = ! empty($in['city']) ? DeliveryRate::where('slug', $in['city'])->first() : null;
        $goods = $itemsTotal + $dieCharge + $addonsTotal;
        $delivery = null;
        $deliveryFree = false;
        if ($rate) {
            $deliveryFree = $rate->free_over && $goods >= (float) $rate->free_over;
            $delivery = $deliveryFree ? 0.0 : (float) $rate->fee;
        }

        // --- tax + total -----------------------------------------------
        $tax = 0.0;
        if (Settings::bool('tax_enabled')) {
            $tax = round(($goods + ($delivery ?? 0)) * Settings::float('tax_percent') / 100);
        }
        $total = $goods + ($delivery ?? 0) + $tax;

        $labels = [
            'size_label' => $custom ? "Custom {$custom['length']}×{$custom['width']}".($p->dimension_mode === 'lw' ? '' : "×{$custom['height']}").' mm' : $size->label,
            'material_label' => $material->name,
            'print_label' => PrintAddon::TYPES[$print] ?? $print,
            'finish_label' => FinishAddon::TYPES[$finish] ?? $finish,
            'addon_labels' => collect($addonLines)->pluck('name')->all(),
        ];

        return array_merge($result, [
            'ok' => ! $manual,
            'unit_price' => $unitDisplay,
            'unit_parts' => ['base' => $calc['base'], 'print' => $calc['print'], 'finish' => $calc['finish']],
            'items_total' => $itemsTotal,
            'die_charge' => $dieCharge,
            'addons' => $addonLines,
            'addons_total' => $addonsTotal,
            'goods_total' => $goods,
            'delivery_fee' => $delivery,
            'delivery_free' => $deliveryFree,
            'delivery_city' => $rate?->city,
            'tax' => $tax,
            'total' => $total,
            'rush' => $rush,
            'is_printed' => $print !== 'none' || (bool) $custom,
            'breaks' => $this->priceBreaks($p, $baseRows, $printRows, $finishRows, $print, $finish, $qty, $rushPct),
            'eta' => $this->eta($rate, $rush),
            'valid_until' => now()->addDays(Settings::int('quote_validity_days', 7))->toDateString(),
            'config' => array_merge($labels, [
                'size' => $custom ? 'custom' : $size->id,
                'size_id' => $size->id,
                'custom' => $custom,
                'material' => $material->id,
                'print' => $print,
                'finish' => $finish,
                'addons' => array_column($addonLines, 'slug'),
                'qty' => $qty,
                'city' => $in['city'] ?? null,
                'rush' => $rush,
            ]),
            'internal' => [
                'cost_total' => round($costItems + $dieCost + $addonsCost, 2),
                'cost_items' => round($costItems, 2),
                'die_cost' => $dieCost,
                'addons_cost' => round($addonsCost, 2),
            ],
        ]);
    }

    /** Strip everything internal before sending to a browser. */
    public function publicView(array $q): array
    {
        unset($q['internal']);

        return $q;
    }

    public function roundTo(float $amount): float
    {
        $step = Settings::int('rounding', 5) === 1 ? 1 : 5;

        return (float) (round($amount / $step) * $step);
    }

    // ---------------------------------------------------------------------

    private function tierRow(Collection $rows, int $qty)
    {
        $sorted = $rows->sortBy('qty_min')->values();
        $match = $sorted->last(fn ($r) => $r->qty_min <= $qty);

        return $match ?? $sorted->first();
    }

    private function unitFor(Collection $baseRows, Collection $printRows, Collection $finishRows, string $print, string $finish, int $qty): array
    {
        $base = $this->tierRow($baseRows, $qty);

        $printRow = $this->tierRow($printRows->where('type', $print), $qty);
        if (! $printRow && ($print !== 'none' || $printRows->isNotEmpty())) {
            return ['error' => 'That print option isn’t available for this product — please request a quote.'];
        }

        $finishRow = null;
        if ($finish !== 'none' || $finishRows->where('type', 'none')->isNotEmpty()) {
            $finishRow = $this->tierRow($finishRows->where('type', $finish), $qty);
            if (! $finishRow && $finish !== 'none') {
                return ['error' => 'That finish isn’t available for this product — please request a quote.'];
            }
        }

        $p = (float) ($printRow?->price ?? 0);
        $f = (float) ($finishRow?->price ?? 0);

        return [
            'base' => (float) $base->price, 'print' => $p, 'finish' => $f,
            'unit' => (float) $base->price + $p + $f,
            'cost' => (float) $base->cost + (float) ($printRow?->cost ?? 0) + (float) ($finishRow?->cost ?? 0),
        ];
    }

    private function priceBreaks(Product $p, Collection $baseRows, Collection $printRows, Collection $finishRows, string $print, string $finish, int $qty, float $rushPct): array
    {
        $options = collect($p->qty_options ?: [100, 250, 500, 1000])->map(fn ($q) => (int) $q)->filter(fn ($q) => $q >= $p->moq)->values();
        $first = null;
        $out = [];
        foreach ($options as $q) {
            $c = $this->unitFor($baseRows, $printRows, $finishRows, $print, $finish, $q);
            if (isset($c['error'])) {
                continue;
            }
            $total = $this->roundTo($c['unit'] * (1 + $rushPct / 100) * $q);
            $unit = round($total / $q, 2);
            $first ??= $unit;
            $out[] = [
                'qty' => $q, 'unit' => $unit, 'total' => $total,
                'save_pct' => $first > 0 ? max(0, (int) round((1 - $unit / $first) * 100)) : 0,
                'current' => $q === $qty,
            ];
        }

        return $out;
    }

    /** @return array{0: ?ProductSize, 1: ?array, 2: bool, 3: ?string, 4: ?string} */
    private function resolveCustomSize(Product $p, array $c, Collection $prices): array
    {
        if (! $p->allow_custom_size) {
            return [null, null, true, null, 'Custom sizes are not available for this product.'];
        }
        $l = (int) ($c['length'] ?? 0);
        $w = (int) ($c['width'] ?? 0);
        $h = $p->dimension_mode === 'lw' ? null : (int) ($c['height'] ?? 0);
        if ($l <= 0 || $w <= 0 || ($p->dimension_mode !== 'lw' && $h <= 0)) {
            return [null, null, false, null, 'Enter length, width'.($p->dimension_mode === 'lw' ? '' : ' and height').' in mm.'];
        }
        $custom = ['length' => $l, 'width' => $w, 'height' => $h];

        foreach (['length' => $l, 'width' => $w, 'height' => $h] as $dim => $val) {
            $limit = $p->custom_limits[['length' => 'l', 'width' => 'w', 'height' => 'h'][$dim]] ?? null;
            if ($val !== null && $limit && ($val < $limit[0] || $val > $limit[1])) {
                return [null, $custom, true, null, "Custom {$dim} must be between {$limit[0]} and {$limit[1]} mm — send us a quote request for anything outside this range."];
            }
        }

        $metric = ProductSize::metric($l, $w, $h, $p->dimension_mode);
        $bracket = $p->sizes->where('is_active', true)
            ->filter(fn ($s) => $s->width < 10000 && $s->metric >= $metric && $prices->where('product_size_id', $s->id)->isNotEmpty())
            ->sortBy('metric')->first();

        if (! $bracket) {
            return [null, $custom, true, null, 'This size is larger than our standard price range — we will quote it manually.'];
        }

        return [$bracket, $custom, false, "Custom size is priced in the “{$bracket->label}” size bracket. Final price is confirmed after artwork check.", null];
    }

    private function availableTypes(Collection $rows, array $labels): array
    {
        $types = $rows->pluck('type')->unique()->all();
        $out = [];
        foreach ($labels as $key => $label) {
            if (in_array($key, $types, true)) {
                $out[] = ['key' => $key, 'label' => $label];
            }
        }

        // “None” is always offered unless the product only exists in printed form (e.g. stickers)
        if (! in_array('none', $types, true) && ! $types) {
            $out[] = ['key' => 'none', 'label' => $labels['none']];
        }

        return $out;
    }

    private function eta(?DeliveryRate $rate, bool $rush): array
    {
        $min = $rush ? Settings::int('rush_days', 3) : Settings::int('production_days_min', 5);
        $max = $rush ? Settings::int('rush_days', 3) : Settings::int('production_days_max', 7);
        $out = ['production' => $min === $max ? "{$min} working days" : "{$min}–{$max} working days"];

        if ($rate) {
            $from = $this->addWorkingDays(now(), $min + ($rate->same_day ? 0 : $rate->eta_min));
            $to = $this->addWorkingDays(now(), $max + ($rate->same_day ? 0 : $rate->eta_max));
            $out['date_from'] = $from->toDateString();
            $out['date_to'] = $to->toDateString();
            $out['text'] = 'Delivered to '.$rate->city.' by '.$from->format('j M').($from->isSameDay($to) ? '' : ' – '.$to->format('j M'));
            $out['same_day'] = $rate->same_day;
        } else {
            $out['text'] = 'Production '.$out['production'].' + delivery. Choose your city for the exact date.';
        }

        return $out;
    }

    private function addWorkingDays(Carbon $from, int $days): Carbon
    {
        $d = $from->copy();
        while ($days > 0) {
            $d->addDay();
            if (! $d->isSunday()) {
                $days--;
            }
        }

        return $d;
    }
}
