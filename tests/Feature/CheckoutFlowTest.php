<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CheckoutFlowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seedShop();
        Storage::fake('local');
        Mail::fake();
    }

    private function addMailer(int $qty = 250, string $print = 'full_colour'): void
    {
        $p = \App\Models\Product::where('slug', 'mailer-boxes')->first();
        $d = app(\App\Services\PricingEngine::class)->defaults($p);
        $this->post('/cart/add', ['product' => 'mailer-boxes', 'config' => json_encode(array_merge($d, ['qty' => $qty, 'print' => $print]))])->assertRedirect('/cart');
    }

    private function details(array $over = []): array
    {
        return array_merge(['name' => 'Ayesha Khan', 'phone' => '0300-1234567', 'email' => 'ayesha@example.com', 'city' => 'islamabad', 'address' => 'House 12, Street 4, F-7, Islamabad', 'payment_method' => 'bank'], $over);
    }

    public function test_guest_can_order_with_advance_and_upload_payment_proof(): void
    {
        $this->addMailer();
        $this->get('/cart')->assertOk()->assertSee('Mailer Boxes');
        $this->get('/checkout')->assertOk()->assertSee('Advance to pay now', false);

        $res = $this->post('/checkout', $this->details());
        $order = Order::first();
        $res->assertRedirect(route('order.success', $order->token));

        $this->assertEquals('received', $order->status->value);
        $this->assertEquals('03001234567', $order->phone);
        $this->assertEquals(50, $order->advance_percent);
        $this->assertEquals(ceil($order->total * 0.5 / 5) * 5, (float) $order->advance_required);
        $this->assertGreaterThan(0, (float) $order->cost_total);
        $this->assertEquals(1, Customer::count());
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'type' => 'advance', 'status' => 'pending']);
        $this->assertMatchesRegularExpression('/^KH-\d{4}-\d{4}$/', $order->number);

        // order page shows bank details + upload form
        $this->get(route('order.success', $order->token))->assertOk()->assertSee($order->number)->assertSee(setting('bank_iban'));

        $png = UploadedFile::fake()->image('slip.png');
        $this->post(route('order.payment', $order->token), ['screenshot' => $png, 'txn_id' => 'TXN123'])->assertSessionHasNoErrors();
        $pay = Payment::first();
        $this->assertEquals('TXN123', $pay->txn_id);
        $this->assertNotNull($pay->screenshot_path);
        Storage::disk('local')->assertExists($pay->screenshot_path);

        // verifying the payment updates paid_total
        $pay->update(['status' => 'verified', 'paid_at' => now()]);
        $this->assertEquals((float) $order->advance_required, (float) $order->fresh()->paid_total);
        $this->assertTrue($order->fresh()->advancePaid());
    }

    public function test_cod_is_only_offered_for_small_unprinted_orders(): void
    {
        // custom printed → no COD
        $this->addMailer(100, 'full_colour');
        $this->get('/checkout')->assertDontSee('value="cod"', false);
        $this->post('/checkout', $this->details(['payment_method' => 'cod']))->assertSessionHasErrors('payment_method');
        $this->assertEquals(0, Order::count());

        // sample kit is COD-able
        $this->flushSession();
        $this->post('/sample-kit')->assertRedirect('/cart');
        $this->get('/checkout')->assertSee('value="cod"', false);
        $this->post('/checkout', $this->details(['payment_method' => 'cod']));
        $o = Order::first();
        $this->assertEquals(0, (float) $o->advance_required);
        $this->assertTrue($o->items->first()->is_sample_kit);
        $this->assertDatabaseHas('payments', ['order_id' => $o->id, 'type' => 'cod']);
    }

    public function test_cod_limit_is_configurable(): void
    {
        Settings::set('cod_limit', 100);
        $this->post('/sample-kit');
        $this->get('/checkout')->assertDontSee('value="cod"', false);
    }

    public function test_phone_validation_and_required_fields(): void
    {
        $this->addMailer();
        $this->post('/checkout', $this->details(['phone' => '12345']))->assertSessionHasErrors('phone');
        $this->post('/checkout', $this->details(['address' => 'short']))->assertSessionHasErrors('address');
        $this->post('/checkout', $this->details(['city' => 'atlantis']))->assertSessionHasErrors('city');
        $this->assertEquals(0, Order::count());
    }

    public function test_empty_cart_redirects(): void
    {
        $this->get('/checkout')->assertRedirect('/cart');
    }

    public function test_updating_a_missing_cart_line_returns_not_found(): void
    {
        $this->patch('/cart/not-a-real-line', ['qty' => 2])->assertNotFound();
    }

    public function test_prices_are_recomputed_so_stale_carts_cannot_underpay(): void
    {
        $this->addMailer(250);
        $before = app(\App\Services\CartService::class)->totals()['items_total'];
        \App\Models\BasePrice::query()->update(['price' => \Illuminate\Support\Facades\DB::raw('price * 2')]);
        $after = app(\App\Services\CartService::class)->totals()['items_total'];
        $this->assertGreaterThan($before, $after);
    }

    public function test_artwork_upload_in_cart_is_attached_to_the_order(): void
    {
        $this->addMailer();
        $id = array_key_first(app(\App\Services\CartService::class)->raw()['items']);
        $this->post("/cart/{$id}/artwork", ['artwork' => UploadedFile::fake()->createWithContent('logo.pdf', "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF")])->assertSessionHasNoErrors();
        $this->post('/checkout', $this->details());
        $order = Order::first();
        $this->assertEquals(1, $order->artworks()->where('kind', 'customer')->count());
        $this->assertEquals('artwork_review', $order->status->value);
        $this->assertEquals('upload', $order->items->first()->artwork_mode);
    }

    public function test_coupon_and_referral_discounts(): void
    {
        Coupon::create(['code' => 'WELCOME200', 'type' => 'fixed', 'value' => 200, 'min_order' => 0, 'max_uses' => 1]);
        $this->addMailer();
        $before = app(\App\Services\CartService::class)->totals()['total'];
        $this->post('/cart/coupon', ['coupon' => 'welcome200'])->assertSessionHasNoErrors();
        $this->assertEquals($before - 200, app(\App\Services\CartService::class)->totals()['total']);
        $this->post('/checkout', $this->details());
        $this->assertEquals('WELCOME200', Order::first()->coupon_code);
        $this->assertEquals(1, Coupon::first()->used_count);

        // used up
        $this->addMailer();
        $this->post('/cart/coupon', ['coupon' => 'WELCOME200'])->assertSessionHasErrors('coupon');
    }

    public function test_track_order_needs_number_and_matching_phone(): void
    {
        $this->addMailer();
        $this->post('/checkout', $this->details());
        $order = Order::first();
        $this->post('/track', ['number' => $order->number, 'phone' => '03009999999'])->assertSessionHasErrors('number');
        $this->post('/track', ['number' => $order->number, 'phone' => '0300 1234567'])->assertRedirect(route('track.show', $order->token));
        $this->get(route('track.show', $order->token))->assertOk()->assertSee('Received')->assertSee($order->number);
    }

    public function test_reorder_link_puts_items_back_in_the_cart(): void
    {
        $this->addMailer(500);
        $this->post('/checkout', $this->details());
        $order = Order::first();
        $this->flushSession();
        $this->get(route('reorder', $order->token))->assertRedirect('/cart');
        $this->assertCount(1, app(\App\Services\CartService::class)->lines());
        $this->assertEquals(500, app(\App\Services\CartService::class)->lines()[0]['qty']);
    }

    public function test_invoice_requires_a_signed_url(): void
    {
        $this->addMailer();
        $this->post('/checkout', $this->details());
        $order = Order::first();
        $this->get('/invoice/'.$order->token)->assertForbidden();
        $r = $this->get($order->invoiceUrl())->assertOk();
        $this->assertEquals('application/pdf', $r->headers->get('content-type'));
    }

    public function test_confirmation_email_is_queued_and_whatsapp_link_logged(): void
    {
        $this->addMailer();
        $this->post('/checkout', $this->details());
        Mail::assertQueued(\App\Mail\TemplatedMail::class, fn ($m) => $m->hasTo('ayesha@example.com'));
        $this->assertDatabaseHas('notification_logs', ['channel' => 'whatsapp', 'template_key' => 'order_confirmation']);
    }

    public function test_sample_credit_is_issued_when_kit_is_delivered(): void
    {
        $this->post('/sample-kit');
        $this->post('/checkout', $this->details(['payment_method' => 'cod']));
        $order = Order::first();
        $order->setStatus(\App\Enums\OrderStatus::Delivered);
        $coupon = Coupon::where('source', 'sample_kit')->first();
        $this->assertNotNull($coupon);
        $this->assertEquals($order->customer_id, $coupon->customer_id);
        $this->assertEquals(750.0, (float) $coupon->value);
    }
}
