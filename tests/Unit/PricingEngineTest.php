<?php

namespace Tests\Unit;

use App\Models\BasePrice;
use App\Models\Product;
use App\Services\PricingEngine;
use App\Services\Settings;
use Tests\TestCase;

class PricingEngineTest extends TestCase
{
    private PricingEngine $engine;

    private Product $mailer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedShop();
        $this->engine = app(PricingEngine::class);
        $this->mailer = Product::where('slug', 'mailer-boxes')->first();
    }

    private function base(array $over = []): array
    {
        return array_merge(['qty' => 250, 'print' => 'full_colour', 'finish' => 'none', 'addons' => [], 'city' => null, 'rush' => false], $over);
    }

    public function test_total_follows_the_documented_formula(): void
    {
        $q = $this->engine->quote($this->mailer, $this->base(['city' => 'islamabad']));
        $this->assertTrue($q['ok']);

        $size = $this->mailer->sizes()->where('is_default', true)->first();
        $mat = $this->mailer->materials()->where('is_default', true)->first();
        $base = BasePrice::where('product_size_id', $size->id)->where('product_material_id', $mat->id)->where('qty_min', 250)->value('price');
        $print = $this->mailer->printAddons()->where('type', 'full_colour')->where('qty_min', 250)->value('price');
        $die = $this->mailer->dieCharges()->where('product_size_id', $size->id)->value('amount');

        $items = $this->engine->roundTo(($base + $print) * 250);
        $this->assertEquals($items, $q['items_total']);
        $this->assertEquals($die, $q['die_charge']);
        // Islamabad delivery is free above the threshold set in the seeder
        $this->assertEquals($items + $die + ($q['delivery_fee'] ?? 0), $q['total']);
    }

    public function test_quantity_tiers_lower_the_unit_price(): void
    {
        $small = $this->engine->quote($this->mailer, $this->base(['qty' => 100]));
        $big = $this->engine->quote($this->mailer, $this->base(['qty' => 1000]));
        $this->assertLessThan($small['unit_price'], $big['unit_price']);
        $this->assertCount(4, $small['breaks']);
        $this->assertTrue(collect($small['breaks'])->firstWhere('qty', 100)['current']);
    }

    public function test_below_moq_is_rejected(): void
    {
        $q = $this->engine->quote($this->mailer, $this->base(['qty' => 10]));
        $this->assertFalse($q['ok']);
        $this->assertStringContainsString('Minimum order', $q['errors'][0]);
    }

    public function test_rounding_to_nearest_five_or_one(): void
    {
        Settings::set('rounding', 5);
        $this->assertEquals(1235.0, $this->engine->roundTo(1233.4));
        Settings::set('rounding', 1);
        $this->assertEquals(1233.0, $this->engine->roundTo(1233.4));
    }

    public function test_custom_size_uses_the_next_size_bracket(): void
    {
        $q = $this->engine->quote($this->mailer, $this->base(['size' => 'custom', 'custom' => ['length' => 260, 'width' => 190, 'height' => 90]]));
        $this->assertTrue($q['ok']);
        $this->assertStringContainsString('Large', $q['size_note']);
        $this->assertEquals('custom', $q['config']['size']);
    }

    public function test_custom_size_outside_limits_becomes_manual_quote(): void
    {
        $q = $this->engine->quote($this->mailer, $this->base(['size' => 'custom', 'custom' => ['length' => 900, 'width' => 190, 'height' => 90]]));
        $this->assertFalse($q['ok']);
        $this->assertTrue($q['manual_quote']);

        $huge = $this->engine->quote($this->mailer, $this->base(['size' => 'custom', 'custom' => ['length' => 450, 'width' => 350, 'height' => 200]]));
        $this->assertTrue($huge['manual_quote']);
    }

    public function test_rush_adds_the_configured_percentage(): void
    {
        $normal = $this->engine->quote($this->mailer, $this->base());
        $rush = $this->engine->quote($this->mailer, $this->base(['rush' => true]));
        $this->assertGreaterThan($normal['items_total'], $rush['items_total']);
        $this->assertEqualsWithDelta($normal['items_total'] * 1.25, $rush['items_total'], 6);
    }

    public function test_addons_and_tax_are_included(): void
    {
        Settings::set('tax_enabled', 1);
        Settings::set('tax_percent', 10);
        $q = $this->engine->quote($this->mailer, $this->base(['addons' => ['printed-tape', 'sticker-seal']]));
        $this->assertCount(2, $q['addons']);
        $this->assertGreaterThan(0, $q['addons_total']);
        $this->assertEquals(round(($q['items_total'] + $q['die_charge'] + $q['addons_total']) * 0.10), $q['tax']);
    }

    public function test_delivery_depends_on_city_and_free_over_threshold(): void
    {
        $khi = $this->engine->quote($this->mailer, $this->base(['qty' => 100, 'city' => 'karachi']));
        $this->assertEquals(550.0, $khi['delivery_fee']);
        $none = $this->engine->quote($this->mailer, $this->base(['qty' => 100]));
        $this->assertNull($none['delivery_fee']);
        $big = $this->engine->quote($this->mailer, $this->base(['qty' => 1000, 'city' => 'karachi']));
        $this->assertTrue($big['delivery_free'] || $big['delivery_fee'] === 0.0 || $big['goods_total'] < 30000);
    }

    public function test_cost_stays_in_internal_key_only(): void
    {
        $q = $this->engine->quote($this->mailer, $this->base());
        $this->assertArrayHasKey('internal', $q);
        $this->assertGreaterThan(0, $q['internal']['cost_total']);
        $public = $this->engine->publicView($q);
        $this->assertArrayNotHasKey('internal', $public);
        $this->assertStringNotContainsString('cost', json_encode($public));
    }

    public function test_every_seeded_product_can_be_priced_with_defaults(): void
    {
        foreach (Product::where('type', 'custom')->get() as $p) {
            $q = $this->engine->quote($p, []);
            $this->assertTrue($q['ok'], $p->slug.': '.json_encode($q['errors'] ?? []));
            $this->assertGreaterThan(0, $q['total']);
        }
    }

    public function test_missing_price_row_requests_manual_quote(): void
    {
        BasePrice::where('product_id', $this->mailer->id)->delete();
        $q = $this->engine->quote($this->mailer, $this->base());
        $this->assertFalse($q['ok']);
        $this->assertTrue($q['manual_quote']);
    }

    public function test_print_type_without_a_price_row_is_rejected(): void
    {
        $this->mailer->printAddons()->where('type', 'full_colour')->delete();
        $q = $this->engine->quote($this->mailer, $this->base(['print' => 'full_colour']));

        $this->assertFalse($q['ok']);
        $this->assertTrue($q['manual_quote']);
        $this->assertStringContainsString('print option', $q['errors'][0]);
    }

    public function test_inactive_delivery_city_is_rejected(): void
    {
        $q = $this->engine->quote($this->mailer, $this->base(['city' => 'not-a-city']));

        $this->assertFalse($q['ok']);
        $this->assertStringContainsString('delivery city', $q['errors'][0]);
    }
}
