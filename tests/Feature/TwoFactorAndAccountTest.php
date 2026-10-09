<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorAndAccountTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seedShop();
        Mail::fake();
    }

    public function test_admin_must_enrol_then_pass_totp_before_entering_the_panel(): void
    {
        config(['khulo.require_2fa' => true]);
        $user = User::factory()->create(['role' => 'owner', 'email' => 'boss@khulo.pk']);
        $this->actingAs($user);

        // not enrolled → forced to setup
        $this->get('/admin')->assertRedirect(route('admin.2fa.setup'));
        $this->get('/admin/orders')->assertRedirect(route('admin.2fa.setup'));
        $this->get(route('admin.2fa.setup'))->assertOk()->assertSee('<svg', false)->assertSee('Turn on two-factor');

        $secret = $user->fresh()->two_factor_secret;
        $g = new Google2FA;
        // wrong code is refused
        $this->post(route('admin.2fa.confirm'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertNull($user->fresh()->two_factor_confirmed_at);
        // right code enrols and shows recovery codes
        $res = $this->post(route('admin.2fa.confirm'), ['code' => $g->getCurrentOtp($secret)])->assertOk()->assertSee('recovery codes');
        $this->assertTrue($user->fresh()->hasTwoFactor());
        $this->assertCount(8, $user->fresh()->two_factor_recovery_codes);
        $this->get('/admin')->assertOk();

        // a new login session must pass the challenge
        $this->flushSession();
        $this->actingAs($user->fresh());
        $this->get('/admin')->assertRedirect(route('admin.2fa.challenge'));
        $this->post(route('admin.2fa.verify'), ['code' => '123456'])->assertSessionHasErrors('code');
        $this->get('/admin')->assertRedirect(route('admin.2fa.challenge'));
        $this->post(route('admin.2fa.verify'), ['code' => $g->getCurrentOtp($secret)])->assertRedirect();
        $this->get('/admin')->assertOk();
    }

    public function test_recovery_code_works_once(): void
    {
        config(['khulo.require_2fa' => true]);
        $user = User::factory()->create(['role' => 'owner']);
        $this->actingAs($user);
        $this->get(route('admin.2fa.setup'));
        $secret = $user->fresh()->two_factor_secret;
        $html = $this->post(route('admin.2fa.confirm'), ['code' => (new Google2FA)->getCurrentOtp($secret)])->getContent();
        preg_match('/class="select-all">([^<]+)</', $html, $m);
        $code = $m[1];

        $this->flushSession();
        $this->actingAs($user->fresh());
        $this->post(route('admin.2fa.verify'), ['code' => $code])->assertRedirect();
        $this->get('/admin')->assertOk();
        $this->assertCount(7, $user->fresh()->two_factor_recovery_codes);

        $this->flushSession();
        $this->actingAs($user->fresh());
        $this->post(route('admin.2fa.verify'), ['code' => $code])->assertSessionHasErrors('code');
    }

    public function test_totp_attempts_are_rate_limited(): void
    {
        config(['khulo.require_2fa' => true]);
        $user = User::factory()->create(['role' => 'owner', 'two_factor_secret' => (new Google2FA)->generateSecretKey(), 'two_factor_confirmed_at' => now(), 'two_factor_recovery_codes' => []]);
        $this->actingAs($user);
        for ($i = 0; $i < 6; $i++) {
            $this->post(route('admin.2fa.verify'), ['code' => '111111']);
        }
        $this->post(route('admin.2fa.verify'), ['code' => '111111'])->assertStatus(429);
    }

    public function test_secrets_are_stored_encrypted(): void
    {
        $u = User::factory()->create(['two_factor_secret' => 'ABCDEF234567ABCD']);
        $raw = \DB::table('users')->where('id', $u->id)->value('two_factor_secret');
        $this->assertNotEquals('ABCDEF234567ABCD', $raw);
    }

    private function orderFor(string $phone, string $email): Order
    {
        $c = Customer::create(['name' => 'Zara', 'phone' => $phone, 'email' => $email]);

        return Order::create(['customer_id' => $c->id, 'name' => 'Zara', 'phone' => $phone, 'email' => $email, 'city' => 'Lahore', 'address' => 'Some address here 12', 'payment_method' => 'bank', 'total' => 5000, 'status' => 'delivered']);
    }

    public function test_customer_signs_in_with_email_magic_link_and_sees_orders(): void
    {
        $o = $this->orderFor('03005550001', 'zara@example.com');
        $this->post('/account/login', ['identifier' => 'zara@example.com'])->assertSessionHas('status');
        $link = null;
        Mail::assertQueued(\App\Mail\TemplatedMail::class, function ($m) use (&$link) {
            $link = $m->ctaUrl;

            return true;
        });
        $this->get('/account')->assertRedirect(route('account.login'));
        $this->get($link)->assertRedirect(route('account.dashboard'));
        $this->get('/account')->assertOk()->assertSee($o->number)->assertSee('Reorder');
        // tampered link rejected
        $this->flushSession();
        $this->get($link.'x')->assertForbidden();
        // unknown email gives the same answer (no account enumeration)
        $this->post('/account/login', ['identifier' => 'nobody@example.com'])->assertSessionHas('status');
    }

    public function test_customer_signs_in_with_order_number_and_phone(): void
    {
        $o = $this->orderFor('03005550002', 'z2@example.com');
        $this->post('/account/login/order', ['number' => $o->number, 'phone' => '0300-5550003'])->assertSessionHasErrors('number');
        $this->post('/account/login/order', ['number' => $o->number, 'phone' => '0300-5550002'])->assertRedirect(route('account.dashboard'));
        $this->get('/account')->assertOk();
        $this->post('/account/addresses', ['label' => 'Shop', 'city' => 'Lahore', 'address' => 'Shop 5, Liberty Market Lahore'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('customer_addresses', ['city' => 'Lahore']);
        $this->get('/account')->assertSee('Shop 5, Liberty Market');
        $this->post('/account/logout')->assertRedirect('/');
        $this->get('/account')->assertRedirect(route('account.login'));
    }

    public function test_sms_otp_hidden_until_provider_enabled(): void
    {
        $this->get('/account/login')->assertDontSee('mobile number');
        $this->post('/account/login', ['identifier' => '03001234567'])->assertStatus(422);
    }
}
