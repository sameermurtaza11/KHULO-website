<?php

namespace Tests\Feature;

use App\Models\Product;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seedShop();
    }

    public function test_public_pages_render(): void
    {
        foreach (['/', '/products', '/mailer-boxes', '/custom-courier-bags', '/paper-bags', '/pizza-cake-boxes', '/stickers-and-tape', '/thank-you-cards',
            '/mailer-boxes-islamabad', '/pizza-cake-boxes-rawalpindi', '/pricing', '/sample-kit', '/our-work', '/blog', '/blog/kraft-vs-white-mailer-boxes',
            '/faq', '/contact', '/get-quote', '/track', '/cart', '/for-bakeries', '/for-instagram-sellers', '/shipping-policy', '/about', '/account/login', '/sitemap.xml', '/robots.txt'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/does-not-exist')->assertNotFound();
        $this->get('/mailer-boxes-lahore')->assertNotFound(); // city page not enabled
    }

    public function test_seo_markup_is_present(): void
    {
        $r = $this->get('/mailer-boxes')->assertOk();
        $r->assertSee('rel="canonical"', false)->assertSee('og:title', false)->assertSee('"@type":"Product"', false)->assertSee('"@type":"BreadcrumbList"', false)->assertSee('"@type":"LocalBusiness"', false);
        $this->get('/')->assertSee('"@type":"FAQPage"', false);
        $this->get('/sitemap.xml')->assertSee('/mailer-boxes-islamabad', false)->assertDontSee('/cart');
        $this->get('/robots.txt')->assertSee('Disallow: /admin')->assertSee('Sitemap:');
    }

    public function test_price_endpoint_returns_quote_without_cost(): void
    {
        $r = $this->postJson('/price', ['product' => 'mailer-boxes', 'qty' => 250, 'city' => 'rawalpindi'])->assertOk();
        $r->assertJsonPath('ok', true)->assertJsonStructure(['total', 'unit_price', 'breaks', 'eta', 'valid_until']);
        $this->assertStringNotContainsString('internal', $r->getContent());
        $this->assertStringNotContainsString('cost', $r->getContent());
        $this->postJson('/price', ['product' => 'nope'])->assertNotFound();
        $this->postJson('/price', ['product' => 'mailer-boxes', 'qty' => 5])->assertJsonPath('ok', false);
    }

    public function test_save_quote_gives_shareable_link_and_pdf(): void
    {
        $r = $this->postJson('/quote/save', ['product' => 'mailer-boxes', 'qty' => 500])->assertOk();
        $this->get($r->json('url'))->assertOk()->assertSee('Estimated total')->assertSee('Valid until');
        $pdf = $this->get($r->json('pdf_url'))->assertOk();
        $this->assertEquals('application/pdf', $pdf->headers->get('content-type'));
        $this->assertDatabaseHas('quotes', ['source' => 'configurator', 'status' => 'draft']);
    }

    public function test_language_toggle_switches_microcopy(): void
    {
        $this->get('/lang/ur')->assertRedirect();
        $this->get('/')->assertSee('Instant price dekhein')->assertSee('English', false);
        $this->get('/lang/en');
        $this->assertNotNull(Product::first());
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get('/')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }

    public function test_utm_is_captured_in_session(): void
    {
        $this->get('/?utm_source=instagram&utm_campaign=eid')->assertOk();
        $this->assertEquals('instagram', session('khulo.utm.utm_source'));
    }

    public function test_analytics_ids_render_scripts_when_configured(): void
    {
        \App\Services\Settings::set('ga4_id', 'G-TEST123');
        \App\Services\Settings::set('meta_pixel_id', '999');
        $this->get('/')->assertSee('G-TEST123', false)->assertSee('fbq', false);
    }
}
