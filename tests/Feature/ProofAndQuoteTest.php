<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Quote;
use App\Services\OrderService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProofAndQuoteTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seedShop();
        Storage::fake('local');
        Mail::fake();
    }

    private function order(): Order
    {
        $c = Customer::create(['name' => 'Bilal', 'phone' => '03001230002', 'email' => 'b@example.com']);

        return Order::create(['customer_id' => $c->id, 'name' => 'Bilal', 'phone' => '03001230002', 'email' => 'b@example.com', 'city' => 'Islamabad', 'address' => 'F-8 Street 3 Islamabad', 'payment_method' => 'bank', 'total' => 10000, 'advance_required' => 5000, 'status' => 'artwork_review']);
    }

    private function sendProof(Order $order, int $v = 1)
    {
        $meta = app(\App\Services\ArtworkService::class)->storeArtwork(UploadedFile::fake()->image('proof.png', 100, 100), 'proofs/'.$order->number);
        $order->artworks()->where('kind', 'proof')->update(['status' => 'superseded']);
        $proof = $order->artworks()->create($meta + ['kind' => 'proof', 'version' => $v, 'status' => 'pending']);
        $order->setStatus(OrderStatus::ProofSent, "Proof v{$v} sent");

        return $proof;
    }

    public function test_proof_sent_notifies_customer_and_link_needs_no_login(): void
    {
        $order = $this->order();
        $this->sendProof($order);
        Mail::assertQueued(\App\Mail\TemplatedMail::class, fn ($m) => $m->hasTo('b@example.com') && str_contains($m->bodyText, $order->proofUrl()));
        $this->get($order->proofUrl())->assertOk()->assertSee('Approve for printing')->assertSee('Proof version 1');
    }

    public function test_customer_approves_proof_and_order_advances(): void
    {
        $order = $this->order();
        $proof = $this->sendProof($order);
        $this->post(route('proof.approve', $order->token), [])->assertSessionHasErrors('confirm');
        $this->post(route('proof.approve', $order->token), ['confirm' => 1])->assertRedirect();
        $this->assertEquals('approved', $proof->fresh()->status);
        $this->assertEquals(OrderStatus::Approved, $order->fresh()->status);
        $this->assertDatabaseHas('proof_events', ['order_id' => $order->id, 'action' => 'approved']);
        $this->assertDatabaseHas('order_status_histories', ['order_id' => $order->id, 'status' => 'approved']);
        // cannot approve twice
        $this->post(route('proof.approve', $order->token), ['confirm' => 1])->assertForbidden();
    }

    public function test_customer_requests_changes_and_new_version_supersedes(): void
    {
        $order = $this->order();
        $p1 = $this->sendProof($order);
        $this->post(route('proof.changes', $order->token), ['comment' => ''])->assertSessionHasErrors('comment');
        $this->post(route('proof.changes', $order->token), ['comment' => 'Please make the logo bigger'])->assertRedirect();
        $this->assertEquals('changes_requested', $p1->fresh()->status);
        $this->assertEquals(OrderStatus::ArtworkReview, $order->fresh()->status);
        $p2 = $this->sendProof($order, 2);
        $this->assertEquals('superseded', $p1->fresh()->status);
        $this->get($order->proofUrl())->assertSee('Proof version 2');
        $this->assertEquals($p2->id, $order->latestProof()->id);
    }

    public function test_dispatch_and_delivery_send_messages_and_stamp_dates(): void
    {
        $order = $this->order();
        $order->update(['courier' => 'TCS', 'tracking_no' => 'T123']);
        $order->setStatus(OrderStatus::Dispatched);
        $this->assertNotNull($order->fresh()->dispatched_at);
        Mail::assertQueued(\App\Mail\TemplatedMail::class, fn ($m) => str_contains($m->bodyText, 'T123'));
        $order->setStatus(OrderStatus::Delivered);
        $this->assertNotNull($order->fresh()->delivered_at);
    }

    public function test_rfq_form_creates_quote_and_notifies(): void
    {
        $data = ['name' => 'Pindi Pizza', 'phone' => '0312-3456789', 'product' => 'pizza-cake-boxes', 'quantity' => 2000, 'city' => 'Rawalpindi', 'email' => 'p@example.com'];
        $this->post('/get-quote', $data)->assertRedirect();
        $q = Quote::first();
        $this->assertEquals('new', $q->status);
        $this->assertEquals('03123456789', $q->phone);
        $this->assertEquals('rfq', $q->source);
        $this->get(route('quote.thanks', $q->token))->assertSee($q->reference);
        Mail::assertQueued(\App\Mail\TemplatedMail::class, fn ($m) => $m->hasTo('p@example.com'));
    }

    public function test_rfq_honeypot_blocks_bots_and_validation_runs(): void
    {
        $this->post('/get-quote', ['website' => 'http://spam.example', 'name' => 'Bot', 'phone' => '03123456789', 'product' => 'x', 'quantity' => 1, 'city' => 'x'])->assertSessionHasErrors('spam');
        $this->post('/get-quote', ['name' => 'A', 'phone' => '1', 'product' => '', 'quantity' => 0, 'city' => ''])->assertSessionHasErrors(['phone', 'product', 'quantity', 'city']);
        $this->assertEquals(0, Quote::count());
    }

    public function test_quote_to_order_flow_with_acceptance(): void
    {
        $quote = Quote::create(['source' => 'rfq', 'status' => 'quoted', 'name' => 'Pindi Pizza', 'phone' => '03123456789', 'city' => 'Rawalpindi', 'product_label' => 'Pizza boxes', 'quantity' => 2000,
            'quote_lines' => [['description' => 'Pizza box 12" printed', 'qty' => 2000, 'total' => 90000], ['description' => 'Delivery', 'qty' => 1, 'total' => 1000]], 'quoted_total' => 91000, 'valid_until' => now()->addDays(7)]);
        $this->get($quote->url())->assertOk()->assertSee('Accept this quote')->assertSee('91,000');
        $this->get(route('quote.pdf', $quote->token))->assertOk();

        $this->post(route('quote.accept', $quote->token), ['address' => 'Shop 4, Commercial Market, Rawalpindi', 'city' => 'rawalpindi', 'payment_method' => 'jazzcash'])->assertRedirect();
        $order = Order::first();
        $this->assertEquals(91000.0, (float) $order->total);
        $this->assertEquals(45500.0, (float) $order->advance_required);
        $this->assertEquals('accepted', $quote->fresh()->status);
        $this->assertEquals($order->id, $quote->fresh()->order_id);
        $this->assertCount(2, $order->items);
        // an accepted quote cannot create a second order
        $this->post(route('quote.accept', $quote->token), ['address' => 'Shop 4, Commercial Market, Rawalpindi', 'city' => 'rawalpindi', 'payment_method' => 'jazzcash'])->assertForbidden();
        $this->assertEquals(1, Order::where('quote_id', $quote->id)->count());
        // expired quotes cannot be accepted
        $q2 = Quote::create(['source' => 'rfq', 'status' => 'quoted', 'name' => 'X', 'phone' => '03123456780', 'quoted_total' => 100, 'valid_until' => now()->subDay()]);
        $this->post(route('quote.accept', $q2->token), ['address' => 'Shop 4, Commercial Market', 'city' => 'rawalpindi', 'payment_method' => 'bank'])->assertForbidden();
    }

    public function test_saved_quote_goes_to_cart_at_todays_price(): void
    {
        $json = $this->postJson('/quote/save', ['product' => 'mailer-boxes', 'qty' => 250])->json();
        $quote = Quote::where('reference', $json['reference'])->first();
        $this->post(route('quote.cart', $quote->token))->assertRedirect('/cart');
        $this->assertCount(1, app(\App\Services\CartService::class)->lines());
    }

    public function test_expire_quotes_and_reorder_reminder_commands(): void
    {
        Quote::create(['source' => 'configurator', 'status' => 'draft', 'valid_until' => now()->subDays(2)]);
        $this->artisan('khulo:expire-quotes')->assertSuccessful();
        $this->assertEquals('expired', Quote::first()->status);

        $o = $this->order();
        $o->forceFill(['status' => 'delivered', 'delivered_at' => now()->subDays(25), 'created_at' => now()->subDays(40)])->saveQuietly();
        $this->artisan('khulo:reorder-reminders')->assertSuccessful();
        $this->assertNotNull($o->fresh()->reorder_reminded_at);
        Mail::assertQueued(\App\Mail\TemplatedMail::class, fn ($m) => str_contains($m->bodyText, route('reorder', $o->token)));
        $this->artisan('khulo:reorder-reminders')->assertSuccessful(); // not sent twice
        Mail::assertQueuedCount(1);
    }

    public function test_review_only_after_delivery_by_the_buyer(): void
    {
        $o = $this->order();
        $this->post(route('order.review', $o->token), ['rating' => 5, 'body' => 'Great'])->assertNotFound();
        $o->forceFill(['status' => 'delivered'])->saveQuietly();
        $this->post(route('order.review', $o->token), ['rating' => 5, 'body' => 'Great boxes!'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('reviews', ['order_id' => $o->id, 'status' => 'pending']);
    }
}
