<?php

namespace Database\Seeders;

use App\Models\Addon;
use App\Models\BasePrice;
use App\Models\DeliveryRate;
use App\Models\DieCharge;
use App\Models\FinishAddon;
use App\Models\PrintAddon;
use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Placeholder catalog + price tables. Every number here is editable in Admin → Prices
 * (CSV import/export and bulk % change are available) — replace with real supplier rates.
 */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->products() as $i => $def) {
            $this->seedProduct($def, $i);
        }

        $this->sampleKit();
        $this->delivery();
        $this->addons();
    }

    private function products(): array
    {
        $tiers = [50, 100, 250, 500, 1000];

        return [
            [
                'slug' => 'mailer-boxes', 'name' => 'Mailer Boxes', 'illustration' => 'mailer', 'mode' => 'lwh', 'moq' => 50,
                'short' => 'Strong, printed e-commerce boxes that make unboxing a moment.',
                'desc' => 'Self-locking corrugated mailer boxes (E-flute) printed with your brand. Tuck-in lid, no glue or tape needed — ships flat, folds in seconds. Ideal for clothing, skincare, accessories and gift hampers.',
                'sizes' => [['Small', 200, 150, 50, 1.0], ['Medium', 250, 180, 80, 1.35, true], ['Large', 320, 240, 100, 1.85], ['XL', 380, 280, 120, 2.5]],
                'materials' => [['Kraft brown', '#C8935A', '3-ply E-flute, 300 GSM kraft liner', 1.0, true], ['White', '#F2EEE6', '3-ply E-flute, 300 GSM white liner', 1.12]],
                'tier_prices' => [50 => 98, 100 => 80, 250 => 64, 500 => 54, 1000 => 46],
                'prints' => ['none' => [0, 0, 0, 0, 0], 'one_colour' => [26, 20, 15, 12, 10], 'full_colour' => [46, 36, 28, 23, 19], 'inside' => [72, 58, 45, 37, 31]],
                'finishes' => ['none' => [0, 0, 0, 0, 0], 'matt' => [16, 12, 10, 8, 7], 'gloss' => [14, 11, 9, 7, 6]],
                'die' => [3500, 4000, 4800, 5800], 'custom_die' => 6500, 'limits' => ['l' => [120, 450], 'w' => [90, 350], 'h' => [20, 200]],
                'specs' => [
                    ['Board', '3-ply E-flute corrugated', 'Ply = number of paper layers. 3-ply is strong enough for most parcels; 5-ply is for heavy items.'],
                    ['Weight (GSM)', '300 GSM liner', 'GSM = grams per square metre — higher means thicker, stiffer paper.'],
                    ['Closure', 'Self-locking tuck lid', 'No tape needed to keep it closed in transit.'],
                    ['Strength', 'Up to ~3 kg parcels (Medium)', null],
                ],
                'use' => ['Clothing & shoes', 'Skincare & cosmetics sets', 'Gift hampers & subscription boxes', 'Daraz / Instagram parcels'],
                'guide' => 'Download the dieline template for your size, keep important text 5 mm inside the fold lines, use 300 DPI images and send CMYK PDF (or PNG/JPG if you do not have a designer — we will do a free design check).',
                'meta' => ['Custom Mailer Boxes in Pakistan — Low MOQ from 50 pcs | KHULO', 'Design and order printed mailer boxes online. Instant price, MOQ from 50 pcs, free design check, delivery in Islamabad & Rawalpindi.'],
            ],
            [
                'slug' => 'custom-courier-bags', 'name' => 'Courier / Flyer Bags', 'illustration' => 'bag', 'mode' => 'lw', 'moq' => 100,
                'short' => 'Tamper-evident printed poly mailers for light parcels.',
                'desc' => 'Waterproof, tear-resistant poly courier bags with self-adhesive seal and your logo. Light, cheap to ship and perfect for apparel, accessories and small items.',
                'sizes' => [['Small', 160, 230, null, 0.7], ['Medium', 250, 300, null, 1.0, true], ['Large', 300, 380, null, 1.4], ['XL', 350, 450, null, 1.85]],
                'materials' => [['White poly', '#F4F4F2', 'Opaque co-extruded poly, 60 micron', 1.0, true], ['Black poly', '#2A2622', 'Opaque co-extruded poly, 60 micron', 1.05]],
                'tier_prices' => [100 => 30, 250 => 23, 500 => 18.5, 1000 => 14.5],
                'prints' => ['none' => [0, 0, 0, 0], 'one_colour' => [7, 5, 4, 3], 'full_colour' => [13, 10, 8, 6.5]],
                'finishes' => ['none' => [0, 0, 0, 0]],
                'die' => [2500, 3000, 3500, 4200], 'custom_die' => 5000, 'limits' => ['l' => [120, 450], 'w' => [150, 550]],
                'specs' => [
                    ['Material', 'Virgin LDPE/HDPE co-extruded poly', null],
                    ['Thickness', '60 micron', 'A micron is a thousandth of a millimetre — 60 micron is a sturdy courier-bag grade.'],
                    ['Seal', 'Self-adhesive, tamper-evident strip', null],
                    ['Print', 'Flexo, up to 2 colours; full-colour on request', null],
                ],
                'use' => ['Apparel & dupattas', 'Accessories & jewellery', 'Books & stationery', 'Anything that is light and not fragile'],
                'guide' => 'Send vector artwork (PDF/AI/SVG) with colours marked. Courier bags print best with bold logos — avoid very thin lines and tiny text.',
                'meta' => ['Printed Courier Bags & Flyer Bags in Pakistan | KHULO', 'Custom printed poly courier bags from 100 pcs. Instant price, tamper-proof seal, delivery from Islamabad & Rawalpindi.'],
            ],
            [
                'slug' => 'paper-bags', 'name' => 'Paper Bags', 'illustration' => 'paper', 'mode' => 'lwh', 'moq' => 100,
                'short' => 'Printed kraft & white paper bags with twisted-paper handles.',
                'desc' => 'Premium paper shopping bags with twisted paper handles and a flat bottom. Perfect for boutiques, bakeries, restaurants and gifting.',
                'sizes' => [['Small', 180, 80, 240, 1.0], ['Medium', 250, 110, 320, 1.5, true], ['Large', 320, 120, 400, 2.1]],
                'materials' => [['Kraft brown', '#C8935A', '120 GSM kraft paper', 1.0, true], ['White', '#F2EEE6', '120 GSM white paper', 1.1]],
                'tier_prices' => [100 => 50, 250 => 41, 500 => 35, 1000 => 30],
                'prints' => ['none' => [0, 0, 0, 0], 'one_colour' => [14, 11, 9, 7.5], 'full_colour' => [26, 21, 17, 14]],
                'finishes' => ['none' => [0, 0, 0, 0], 'matt' => [10, 8, 7, 6]],
                'die' => [3000, 3500, 4200], 'custom_die' => 5500, 'limits' => ['l' => [120, 450], 'w' => [60, 200], 'h' => [150, 500]],
                'specs' => [
                    ['Paper', '120 GSM kraft or white', 'GSM = grams per square metre. 120 GSM feels sturdy but still folds flat.'],
                    ['Handles', 'Twisted paper, glued inside', null],
                    ['Base', 'Flat bottom with reinforcement card', null],
                    ['Capacity', 'Up to ~2 kg (Medium)', null],
                ],
                'use' => ['Boutiques & clothing', 'Bakeries & sweets', 'Restaurants takeaway', 'Gifting & events'],
                'guide' => 'Send a flat PDF with 3 mm bleed. Logo-only designs on kraft look premium and keep costs low.',
                'meta' => ['Custom Paper Bags with Logo in Pakistan | KHULO', 'Order printed paper bags from 100 pcs. Kraft and white, twisted handles, instant price and local delivery.'],
            ],
            [
                'slug' => 'pizza-cake-boxes', 'name' => 'Pizza & Cake Boxes', 'illustration' => 'pizza', 'mode' => 'lwh', 'moq' => 100,
                'short' => 'Printed pizza and cake boxes for outer packaging.',
                'desc' => 'Sturdy corrugated pizza and cake boxes with your branding. For food, we recommend using a grease-proof liner or paper inside — these boxes are intended for outer packaging and not direct food contact.',
                'sizes' => [['Pizza 10"', 260, 260, 40, 1.0], ['Pizza 12"', 310, 310, 40, 1.3, true], ['Pizza 14"', 360, 360, 45, 1.65], ['Cake 1 lb', 230, 230, 110, 1.5], ['Cake 2 lb', 260, 260, 130, 1.9]],
                'materials' => [['Kraft brown', '#C8935A', '3-ply E-flute kraft', 1.0, true], ['White', '#F2EEE6', '3-ply E-flute white', 1.1]],
                'tier_prices' => [100 => 64, 250 => 52, 500 => 44, 1000 => 37],
                'prints' => ['none' => [0, 0, 0, 0], 'one_colour' => [18, 14, 11, 9], 'full_colour' => [34, 27, 22, 18]],
                'finishes' => ['none' => [0, 0, 0, 0]],
                'die' => [3500, 4000, 4800, 4000, 4800], 'custom_die' => 6000, 'limits' => ['l' => [180, 450], 'w' => [180, 450], 'h' => [30, 200]],
                'specs' => [
                    ['Board', '3-ply E-flute corrugated', 'Ply = number of paper layers.'],
                    ['Food contact', 'Outer packaging — use a liner', 'Food-grade coated boxes are available on request via a custom quote.'],
                    ['Closure', 'Tuck-in lid', null],
                ],
                'use' => ['Pizza shops & cloud kitchens', 'Cake & dessert brands', 'Bakeries', 'Events & catering'],
                'guide' => 'One- or two-colour logo prints look best and cost least. Keep ink away from the inside surface.',
                'meta' => ['Custom Pizza & Cake Boxes in Rawalpindi & Islamabad | KHULO', 'Branded pizza and cake boxes from 100 pcs. Instant price estimate, local delivery.'],
            ],
            [
                'slug' => 'stickers-and-tape', 'name' => 'Stickers & Tape', 'illustration' => 'sticker', 'mode' => 'lw', 'moq' => 100,
                'short' => 'Seal stickers and branded packing tape.',
                'desc' => 'Die-cut seal stickers and printed packing tape that finish your parcel and make it look branded.',
                'sizes' => [['Sticker 50×50', 50, 50, null, 1.0, true], ['Sticker 75×75', 75, 75, null, 1.9], ['Sticker 100×50', 100, 50, null, 1.7], ['Printed tape roll (48 mm × 65 m)', 48, 65000, null, 38]],
                'materials' => [['White matt', '#F4F1EA', 'Matt paper sticker / white BOPP tape', 1.0, true], ['Kraft', '#C8935A', 'Kraft paper sticker / brown tape', 1.1]],
                'tier_prices' => [100 => 6.5, 250 => 4.6, 500 => 3.5, 1000 => 2.6],
                'prints' => ['one_colour' => [0, 0, 0, 0], 'full_colour' => [1.4, 1.1, 0.9, 0.7]],
                'finishes' => ['none' => [0, 0, 0, 0], 'matt' => [0.8, 0.6, 0.5, 0.4], 'gloss' => [0.8, 0.6, 0.5, 0.4]],
                'die' => [1500, 1800, 1800, 0], 'custom_die' => 2500, 'limits' => ['l' => [20, 200], 'w' => [20, 200]], 'custom' => true,
                'specs' => [
                    ['Stickers', 'Paper / vinyl, die-cut', null],
                    ['Tape', '48 mm wide, 65 m roll', null],
                    ['Note', 'For tape, quantity means number of rolls', null],
                ],
                'use' => ['Sealing mailer boxes', 'Branding paper bags', 'Labels for jars & bottles', 'Tamper-evident seal'],
                'guide' => 'Send vector artwork. Keep 2 mm safe margin inside the cut line.',
                'meta' => ['Custom Stickers & Branded Packing Tape in Pakistan | KHULO', 'Order logo stickers and printed tape from 100 pcs. Instant price and fast delivery.'],
            ],
            [
                'slug' => 'thank-you-cards', 'name' => 'Thank-you Cards', 'illustration' => 'card', 'mode' => 'lw', 'moq' => 100,
                'short' => 'Printed inserts that turn buyers into repeat customers.',
                'desc' => 'Thick thank-you / care cards printed on art card or kraft card. A simple way to add a personal touch to every parcel.',
                'sizes' => [['Business card 90×55', 90, 55, null, 1.0, true], ['A6 100×148', 100, 148, null, 1.9], ['A5 148×210', 148, 210, null, 3.6]],
                'materials' => [['300 GSM art card', '#F2EEE6', '300 GSM matt art card', 1.0, true], ['Kraft card', '#C8935A', '300 GSM kraft card', 1.05]],
                'tier_prices' => [100 => 12, 250 => 8.5, 500 => 6.5, 1000 => 4.8],
                'prints' => ['one_colour' => [0, 0, 0, 0], 'full_colour' => [3, 2.2, 1.7, 1.3]],
                'finishes' => ['none' => [0, 0, 0, 0], 'matt' => [2, 1.5, 1.2, 1]],
                'die' => [0, 0, 0], 'custom_die' => 1500, 'limits' => ['l' => [50, 300], 'w' => [50, 400]],
                'specs' => [['Card', '300 GSM', 'GSM = grams per square metre. 300 GSM is thick, premium-feeling card.'], ['Print', 'One or both sides', null]],
                'use' => ['Order inserts', 'Care instructions', 'Discount codes & social handles'],
                'guide' => 'Add a QR code to your Instagram or review page. Keep text at least 8 pt.',
                'meta' => ['Custom Thank-you Cards for Online Sellers | KHULO', 'Printed thank-you and care cards from 100 pcs. Instant price estimate, delivery from Islamabad & Rawalpindi.'],
            ],
        ];
    }

    private function seedProduct(array $d, int $i): void
    {
        $p = Product::updateOrCreate(['slug' => $d['slug']], [
            'name' => $d['name'], 'type' => 'custom', 'illustration' => $d['illustration'], 'dimension_mode' => $d['mode'],
            'short_description' => $d['short'], 'description' => $d['desc'], 'moq' => $d['moq'], 'sort' => $i,
            'qty_options' => array_values(array_filter([100, 250, 500, 1000], fn ($q) => $q >= $d['moq'])),
            'allow_custom_size' => $d['custom'] ?? true, 'custom_limits' => $d['limits'],
            'specs' => array_map(fn ($s) => ['label' => $s[0], 'value' => $s[1], 'tip' => $s[2] ?? null], $d['specs']),
            'use_cases' => $d['use'], 'artwork_guide' => $d['guide'], 'meta_title' => $d['meta'][0], 'meta_description' => $d['meta'][1],
            'category' => $d['name'], 'is_active' => true,
        ]);

        $tiers = array_keys($d['tier_prices']);
        $sizes = [];
        foreach ($d['sizes'] as $n => $s) {
            $sizes[] = [$p->sizes()->updateOrCreate(['label' => $s[0]], [
                'length' => $s[1], 'width' => $s[2], 'height' => $s[3], 'is_default' => $s[5] ?? false, 'sort' => $n, 'is_active' => true,
            ]), $s[4]];
        }
        $materials = [];
        foreach ($d['materials'] as $n => $m) {
            $materials[] = [$p->materials()->updateOrCreate(['name' => $m[0]], [
                'swatch' => $m[1], 'spec' => $m[2], 'is_default' => $m[4] ?? false, 'sort' => $n, 'is_active' => true,
            ]), $m[3]];
        }

        foreach ($sizes as [$size, $sf]) {
            foreach ($materials as [$mat, $mf]) {
                foreach ($tiers as $ti => $qty) {
                    $price = $this->roundPrice($d['tier_prices'][$qty] * $sf * $mf);
                    BasePrice::updateOrCreate(
                        ['product_size_id' => $size->id, 'product_material_id' => $mat->id, 'qty_min' => $qty],
                        ['product_id' => $p->id, 'price' => $price, 'cost' => round($price * (0.70 + 0.015 * $ti), 2)],
                    );
                }
            }
        }

        foreach (['prints' => PrintAddon::class, 'finishes' => FinishAddon::class] as $key => $model) {
            foreach ($d[$key] as $type => $row) {
                // the per-product tier list may be shorter/longer than 5 values: align to this product's tiers
                $vals = array_values($row);
                $rowTiers = array_slice(count($tiers) === count($vals) ? $tiers : [50, 100, 250, 500, 1000], 0, count($vals));
                foreach ($vals as $n => $price) {
                    $model::updateOrCreate(['product_id' => $p->id, 'type' => $type, 'qty_min' => $rowTiers[$n]], ['price' => $price, 'cost' => round($price * 0.72, 2)]);
                }
            }
        }

        foreach ($sizes as $n => [$size]) {
            DieCharge::updateOrCreate(['product_id' => $p->id, 'product_size_id' => $size->id], ['amount' => $d['die'][$n] ?? 0, 'cost' => round(($d['die'][$n] ?? 0) * 0.8, 2)]);
        }
        DieCharge::updateOrCreate(['product_id' => $p->id, 'product_size_id' => null], ['amount' => $d['custom_die'], 'cost' => round($d['custom_die'] * 0.8, 2)]);

        $p->update(['from_price' => $p->basePrices()->min('price')]);
    }

    private function roundPrice(float $v): float
    {
        return $v >= 20 ? round($v) : round($v * 2) / 2;
    }

    private function sampleKit(): void
    {
        Product::updateOrCreate(['slug' => 'sample-kit'], [
            'name' => 'KHULO Sample Kit', 'type' => 'sample_kit', 'illustration' => 'mailer', 'moq' => 1, 'sort' => 99,
            'short_description' => 'Feel the board, see the print — then order with confidence.',
            'description' => 'A small box with a printed mailer, courier bag, paper bag, stickers and material swatches. The kit price is credited against your next order.',
            'allow_custom_size' => false, 'qty_options' => [1], 'is_active' => true, 'category' => 'Sample kit',
            'meta_title' => 'Packaging Sample Kit — feel the quality before you order | KHULO',
            'meta_description' => 'Order the KHULO sample kit and get the price credited on your next order.',
        ]);
    }

    private function delivery(): void
    {
        $cities = [
            ['Islamabad', 'islamabad', 250, 15000, 0, 1, true, true, 'Same-day delivery within Islamabad once your order is ready. We deliver to F-sectors, G-sectors, I-sectors, DHA, Bahria Enclave, Gulberg and Blue Area.',
                'Packaging for Islamabad brands, delivered across the capital — from F-6 to Bahria.'],
            ['Rawalpindi', 'rawalpindi', 250, 15000, 0, 1, true, true, 'Same-day delivery within Rawalpindi — Saddar, Satellite Town, Bahria Town, DHA Phase 1–5, Chaklala, Commercial Market and Westridge.',
                'Packaging for Pindi sellers, restaurants and bakeries — delivered the same day it is ready.'],
            ['Lahore', 'lahore', 450, 25000, 2, 3, false, false, 'Delivered by courier within 2–3 days of dispatch. Lahore showroom pickup coming soon.', 'Packaging delivered to Lahore.'],
            ['Faisalabad', 'faisalabad', 450, 25000, 2, 3, false, false, null, null],
            ['Gujranwala', 'gujranwala', 450, 25000, 2, 3, false, false, null, null],
            ['Sialkot', 'sialkot', 450, 25000, 2, 3, false, false, null, null],
            ['Multan', 'multan', 500, 25000, 3, 4, false, false, null, null],
            ['Peshawar', 'peshawar', 500, 25000, 2, 4, false, false, null, null],
            ['Karachi', 'karachi', 550, 30000, 3, 5, false, false, null, null],
            ['Hyderabad', 'hyderabad', 550, 30000, 3, 5, false, false, null, null],
            ['Quetta', 'quetta', 650, 30000, 4, 6, false, false, null, null],
            ['Other city (courier)', 'other', 600, 30000, 3, 6, false, false, null, null],
        ];
        foreach ($cities as $i => [$city, $slug, $fee, $free, $min, $max, $same, $page, $info, $head]) {
            DeliveryRate::updateOrCreate(['slug' => $slug], [
                'city' => $city, 'fee' => $fee, 'free_over' => $free, 'eta_min' => $min, 'eta_max' => $max, 'same_day' => $same,
                'has_page' => $page, 'local_info' => $info, 'headline' => $head, 'sort' => $i, 'is_active' => true,
            ]);
        }
    }

    private function addons(): void
    {
        $rows = [
            ['Sticker seal (50 mm, 1-colour)', 'sticker-seal', 'Branded seal sticker for every box or bag', 3.5, 2.5, true, ['mailer-boxes', 'paper-bags', 'pizza-cake-boxes', 'custom-courier-bags']],
            ['Printed tape (1 roll, 48 mm × 65 m)', 'printed-tape', 'One roll of tape printed with your logo', 650, 450, false, ['mailer-boxes', 'custom-courier-bags', 'paper-bags']],
            ['Thank-you card (90×55, 1-colour)', 'thank-you-card', 'A printed card in every parcel', 6, 4, true, ['mailer-boxes', 'custom-courier-bags', 'paper-bags']],
            ['Tissue paper wrap', 'tissue-wrap', 'Printed tissue to wrap the product', 5, 3.5, true, ['mailer-boxes', 'paper-bags']],
        ];
        foreach ($rows as $i => [$name, $slug, $desc, $price, $cost, $perUnit, $slugs]) {
            Addon::updateOrCreate(['slug' => $slug], [
                'name' => $name, 'description' => $desc, 'price' => $price, 'cost' => $cost, 'per_unit' => $perUnit, 'sort' => $i, 'is_active' => true,
                'product_ids' => Product::whereIn('slug', $slugs)->pluck('id')->all(),
            ]);
        }
    }
}
