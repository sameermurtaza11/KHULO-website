<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Filament\Resources\BasePriceResource;
use App\Filament\Resources\BasePriceResource\Pages\ListBasePrices;
use App\Filament\Resources\OrderResource\Pages\EditOrder;
use App\Filament\Resources\OrderResource\RelationManagers\ArtworksRelationManager;
use App\Filament\Resources\OrderResource\RelationManagers\PaymentsRelationManager;
use App\Filament\Resources\QuoteResource\Pages\EditQuote;
use App\Models\AuditLog;
use App\Models\BasePrice;
use App\Models\Order;
use App\Models\Quote;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seedShop();
        $this->seed(DemoSeeder::class);
        Storage::fake('local');
        Mail::fake();
    }

    private function as(string $role): User
    {
        $u = User::where('role', $role)->first() ?? User::factory()->create(['role' => $role, 'email' => $role.'@test.pk']);
        $this->flushSession();
        $this->actingAs($u);

        return $u;
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/orders')->assertRedirect('/admin/login');
    }

    public function test_owner_can_open_every_admin_page(): void
    {
        $this->as('owner') ?: null;
        $order = Order::first();
        $quote = Quote::first();
        $urls = ['/admin', '/admin/orders', "/admin/orders/{$order->id}/edit", '/admin/quotes', "/admin/quotes/{$quote->id}/edit", '/admin/quotes/create', '/admin/customers',
            '/admin/products', '/admin/base-prices', '/admin/print-addons', '/admin/finish-addons', '/admin/die-charges', '/admin/addons', '/admin/delivery-rates',
            '/admin/suppliers', '/admin/purchase-orders', '/admin/expenses', '/admin/coupons', '/admin/reviews', '/admin/faqs', '/admin/testimonials', '/admin/gallery-items',
            '/admin/message-templates', '/admin/content-pages', '/admin/blog-posts', '/admin/users', '/admin/audit-logs', '/admin/settings', '/admin/reports', '/admin/security'];
        foreach ($urls as $u) {
            $this->get($u)->assertOk();
        }
    }

    public function test_product_edit_pages_with_relation_managers_render(): void
    {
        $owner = User::where('role', 'owner')->first() ?? User::factory()->create(['role' => 'owner']);
        $this->actingAs($owner);
        $p = \App\Models\Product::first();
        $this->get("/admin/products/{$p->id}/edit")->assertOk();
        $this->get("/admin/customers/".\App\Models\Customer::first()->id.'/edit')->assertOk();
        $this->get('/admin/users/'.$owner->id.'/edit')->assertOk();
        $this->get("/admin/base-prices/".BasePrice::first()->id.'/edit')->assertOk();
    }

    public function test_roles_limit_what_staff_can_see(): void
    {
        $ops = User::where('email', 'ops@khulo.pk')->first();
        $this->flushSession();
        $this->actingAs($ops);
        $this->get('/admin/orders')->assertOk();
        $this->get('/admin/suppliers')->assertOk();
        $this->get('/admin/base-prices')->assertForbidden();
        $this->get('/admin/users')->assertForbidden();
        $this->get('/admin/reports')->assertForbidden();
        $this->get('/admin/settings')->assertForbidden();

        $sales = User::where('email', 'sales@khulo.pk')->first();
        $this->flushSession();
        $this->actingAs($sales);
        $this->get('/admin/quotes')->assertOk();
        $this->get('/admin/suppliers')->assertForbidden();
        $this->get('/admin/base-prices')->assertForbidden();
        $order = Order::first();
        $this->get("/admin/orders/{$order->id}/edit")->assertForbidden(); // sales: read-only on orders
    }

    public function test_inactive_staff_cannot_sign_in(): void
    {
        $u = User::factory()->create(['role' => 'ops', 'is_active' => false]);
        $this->assertFalse($u->canAccessPanel(\Filament\Facades\Filament::getPanel('admin')));
    }

    public function test_admin_changes_price_and_the_shop_uses_it_without_a_developer(): void
    {
        $this->as('owner');
        $mailer = \App\Models\Product::where('slug', 'mailer-boxes')->first();
        $before = $this->postJson('/price', ['product' => 'mailer-boxes', 'qty' => 250])->json('items_total');
        $size = $mailer->sizes()->where('is_default', true)->first();
        $mat = $mailer->materials()->where('is_default', true)->first();
        $row = BasePrice::where('product_size_id', $size->id)->where('product_material_id', $mat->id)->where('qty_min', 250)->first();
        Livewire::test(BasePriceResource\Pages\EditBasePrice::class, ['record' => $row->id])->fillForm(['price' => $row->price + 20])->call('save')->assertHasNoFormErrors();
        $after = $this->postJson('/price', ['product' => 'mailer-boxes', 'qty' => 250])->json('items_total');
        $this->assertGreaterThan($before, $after);
        $this->assertTrue(AuditLog::where('auditable_type', BasePrice::class)->where('event', 'updated')->exists());
        $this->assertNotNull(AuditLog::where('auditable_type', BasePrice::class)->latest('id')->first()->user_id);
    }

    public function test_bulk_percent_change_and_csv_round_trip(): void
    {
        $this->as('owner');
        $first = BasePrice::orderBy('id')->first();
        $sum = BasePrice::sum('price');
        Livewire::test(ListBasePrices::class)->callTableAction('bulk_percent', data: ['percent' => 10, 'columns' => ['price', 'cost']])->assertHasNoTableActionErrors();
        $this->assertEqualsWithDelta($sum * 1.10, BasePrice::sum('price'), $sum * 0.01);
        $this->assertGreaterThan((float) $first->price, (float) $first->fresh()->price);

        // CSV export → edit → import
        $csvRows = [];
        ob_start();
        BasePriceResource::exportCsv()->sendContent();
        $csv = ob_get_clean();
        $this->assertStringContainsString('product_slug,size_label,material_name,qty_min,price,cost', $csv);
        $lines = explode("\n", trim($csv));
        $this->assertCount(BasePrice::count() + 1, $lines);
        $cols = str_getcsv($lines[1]);
        $cols[4] = '999';
        $file = UploadedFile::fake()->createWithContent('prices.csv', $lines[0]."\n".implode(',', $cols)."\nbad-slug,x,y,1,1,1\n");
        BasePriceResource::importCsv($file);
        $this->assertEquals(999.0, (float) BasePrice::where('qty_min', $cols[3])->whereHas('product', fn ($q) => $q->where('slug', $cols[0]))->whereHas('size', fn ($q) => $q->where('label', $cols[1]))->whereHas('material', fn ($q) => $q->where('name', $cols[2]))->value('price'));
    }

    public function test_admin_updates_status_and_customer_is_notified(): void
    {
        $this->as('owner');
        $order = Order::where('status', 'received')->first() ?? Order::first();
        $order->forceFill(['status' => 'received', 'email' => 'cust@example.com'])->saveQuietly();
        Livewire::test(EditOrder::class, ['record' => $order->id])->fillForm(['status' => 'in_production', 'courier' => 'TCS'])->call('save')->assertHasNoFormErrors();
        $this->assertEquals(OrderStatus::InProduction, $order->fresh()->status);
        Mail::assertQueued(\App\Mail\TemplatedMail::class, fn ($m) => $m->hasTo('cust@example.com'));
        $this->assertDatabaseHas('order_status_histories', ['order_id' => $order->id, 'status' => 'in_production']);
    }

    public function test_admin_can_send_a_template_message_and_get_whatsapp_link(): void
    {
        $this->as('owner');
        $order = Order::first();
        $order->update(['email' => 'cust@example.com']);
        Livewire::test(EditOrder::class, ['record' => $order->id])->callAction('notify', ['template' => 'payment_pending'])->assertHasNoActionErrors();
        Mail::assertQueued(\App\Mail\TemplatedMail::class);
        $this->assertDatabaseHas('notification_logs', ['order_id' => $order->id, 'template_key' => 'payment_pending', 'channel' => 'whatsapp']);
    }

    public function test_admin_verifies_a_payment_and_paid_total_updates(): void
    {
        $this->as('owner');
        $order = Order::where('status', 'received')->first() ?? Order::first();
        $order->payments()->delete();
        $pay = $order->payments()->create(['type' => 'advance', 'method' => 'bank', 'amount' => 3000, 'status' => 'pending', 'txn_id' => 'X1']);
        Livewire::test(PaymentsRelationManager::class, ['ownerRecord' => $order, 'pageClass' => EditOrder::class])->callTableAction('verify', $pay);
        $this->assertEquals('verified', $pay->fresh()->status);
        $this->assertEquals(3000.0, (float) $order->fresh()->paid_total);
    }

    public function test_admin_uploads_proof_and_customer_is_notified(): void
    {
        $this->as('owner');
        $order = Order::first();
        $order->forceFill(['status' => 'artwork_review', 'email' => 'cust@example.com'])->saveQuietly();
        Livewire::test(ArtworksRelationManager::class, ['ownerRecord' => $order, 'pageClass' => EditOrder::class])
            ->callTableAction('upload_proof', data: ['file' => UploadedFile::fake()->image('proof.png', 200, 200), 'notify' => true])->assertHasNoTableActionErrors();
        $proof = $order->artworks()->where('kind', 'proof')->first();
        $this->assertNotNull($proof);
        $this->assertEquals(1, $proof->version);
        $this->assertEquals(OrderStatus::ProofSent, $order->fresh()->status);
        Mail::assertQueued(\App\Mail\TemplatedMail::class, fn ($m) => str_contains($m->bodyText, $order->proofUrl()));
    }

    public function test_quote_can_be_sent_and_converted_to_order(): void
    {
        $this->as('owner');
        $q = Quote::where('source', 'rfq')->first();
        $q->update(['email' => 'q@example.com', 'quote_lines' => [['description' => 'Pizza boxes', 'qty' => 2000, 'total' => 80000]], 'quoted_total' => 80000]);
        Livewire::test(EditQuote::class, ['record' => $q->id])->callAction('send')->assertHasNoActionErrors();
        $this->assertEquals('quoted', $q->fresh()->status);
        $this->assertNotNull($q->fresh()->valid_until);
        Mail::assertQueued(\App\Mail\TemplatedMail::class, fn ($m) => $m->hasTo('q@example.com'));
        Livewire::test(EditQuote::class, ['record' => $q->id])->callAction('convert', ['address' => 'Shop 1, Commercial Market, Pindi', 'city' => 'Rawalpindi', 'method' => 'bank'])->assertHasNoActionErrors();
        $this->assertEquals('accepted', $q->fresh()->status);
        $this->assertNotNull($q->fresh()->order_id);
    }

    public function test_dashboard_widgets_and_reports_compute(): void
    {
        $this->as('owner');
        $this->get('/admin')->assertOk();
        Livewire::test(\App\Filament\Widgets\StatsOverview::class)->assertSee('Pending advances')->assertSee('Gross margin (30 days)')->assertSee('Revenue (30 days)');
        Livewire::test(\App\Filament\Widgets\LatestOrders::class)->assertSee('Orders needing attention');
        Livewire::test(\App\Filament\Widgets\RevenueChart::class)->assertSuccessful();
        $this->get('/admin/reports')->assertOk()->assertSee('Monthly P&amp;L', false)->assertSee('Margin per product');
        $this->as('ops');
        Livewire::test(\App\Filament\Widgets\StatsOverview::class)->assertSee('Pending advances')->assertDontSee('Gross margin (30 days)');
    }

    public function test_settings_page_saves_values_used_by_the_shop(): void
    {
        $this->as('owner');
        Livewire::test(\App\Filament\Pages\Settings::class)->fillForm(['advance_percent' => 30, 'whatsapp' => '923001112222', 'tax_enabled' => true, 'tax_percent' => 5])->call('save');
        $this->assertEquals(30, (int) setting('advance_percent'));
        $this->assertStringContainsString('923001112222', wa_link());
        $this->assertTrue(\App\Services\Settings::bool('tax_enabled'));
    }

    public function test_audit_log_records_who_changed_what(): void
    {
        $u = $this->as('owner');
        $o = Order::first();
        $o->update(['internal_notes' => 'Call before delivery']);
        $log = AuditLog::where('auditable_type', Order::class)->where('auditable_id', $o->id)->where('event', 'updated')->latest('id')->first();
        $this->assertEquals($u->id, $log->user_id);
        $this->assertEquals('Call before delivery', $log->new_values['internal_notes']);
    }
}
