<?php

namespace App\Http\Controllers;

use App\Mail\TemplatedMail;
use App\Models\Customer;
use App\Models\LoginCode;
use App\Models\Order;
use App\Services\SmsGateway;
use App\Support\Antispam;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

class AccountController extends Controller
{
    public function login(SmsGateway $sms)
    {
        if (auth('customer')->check()) {
            return redirect()->route('account.dashboard');
        }

        return view('account.login', ['smsEnabled' => $sms->enabled(), 'seo' => ['title' => 'My account — sign in', 'robots' => 'noindex,nofollow']]);
    }

    /** Email magic link or phone OTP — the response never reveals whether an account exists. */
    public function request(Request $request, SmsGateway $sms)
    {
        Antispam::validate($request);
        $data = $request->validate(['identifier' => 'required|string|max:120']);
        $id = trim($data['identifier']);
        $isEmail = filter_var($id, FILTER_VALIDATE_EMAIL);

        if ($isEmail) {
            $c = Customer::where('email', $id)->first();
            if ($c) {
                $link = URL::temporarySignedRoute('account.magic', now()->addMinutes(30), ['customer' => $c->id]);
                Mail::to($c->email)->queue(new TemplatedMail('Your KHULO sign-in link', "Salam {$c->name},\n\nUse this link to sign in (valid for 30 minutes). If you did not ask for it, ignore this email.", $link, 'Sign in'));
            }

            return back()->with('status', 'If that email has an account, a sign-in link is on its way.');
        }

        abort_unless($sms->enabled(), 422, 'SMS sign-in is not available yet. Use your email or order number.');
        $phone = Customer::normalizePhone($id);
        if (Customer::where('phone', $phone)->exists()) {
            $code = (string) random_int(100000, 999999);
            LoginCode::where('identifier', $phone)->delete();
            LoginCode::create(['identifier' => $phone, 'code_hash' => Hash::make($code), 'expires_at' => now()->addMinutes(10)]);
            $sms->send($phone, "Your KHULO code is {$code}");
        }

        return redirect()->route('account.verify')->with('identifier', $phone)->with('status', 'If that number has an account, we sent a 6-digit code.');
    }

    public function verifyForm()
    {
        return view('account.verify', ['identifier' => session('identifier'), 'seo' => ['title' => 'Enter your code', 'robots' => 'noindex,nofollow']]);
    }

    public function verify(Request $request)
    {
        $data = $request->validate(['identifier' => 'required|string', 'code' => 'required|digits:6']);
        $phone = Customer::normalizePhone($data['identifier']);
        $row = LoginCode::where('identifier', $phone)->latest()->first();
        if (! $row || $row->expires_at->isPast() || $row->attempts >= 5) {
            return back()->withErrors(['code' => 'This code has expired. Please request a new one.']);
        }
        if (! Hash::check($data['code'], $row->code_hash)) {
            $row->increment('attempts');

            return back()->withInput()->withErrors(['code' => 'That code is not correct.']);
        }
        $row->delete();
        $customer = Customer::where('phone', $phone)->firstOrFail();
        auth('customer')->login($customer, true);
        $request->session()->regenerate();

        return redirect()->route('account.dashboard');
    }

    public function magic(Request $request, Customer $customer)
    {
        abort_unless($request->hasValidSignature(), 403);
        auth('customer')->login($customer, true);
        $request->session()->regenerate();

        return redirect()->route('account.dashboard');
    }

    /** Sign in with order number + phone, same details used for tracking. */
    public function viaOrder(Request $request)
    {
        Antispam::validate($request);
        $data = $request->validate(['number' => 'required|string|max:30', 'phone' => 'required|string|max:20']);
        $order = Order::where('number', strtoupper(trim($data['number'])))->first();
        if (! $order || ! $order->customer || $order->phone !== Customer::normalizePhone($data['phone'])) {
            return back()->withInput()->withErrors(['number' => 'We could not match those details. Check your order number and phone.']);
        }
        auth('customer')->login($order->customer, true);
        $request->session()->regenerate();

        return redirect()->route('account.dashboard');
    }

    public function dashboard()
    {
        $c = auth('customer')->user();

        return view('account.dashboard', [
            'customer' => $c,
            'orders' => $c->orders()->with('items')->latest()->get(),
            'addresses' => $c->addresses()->get(),
            'artworks' => $c->artworks()->limit(12)->get(),
            'coupons' => \App\Models\Coupon::where('customer_id', $c->id)->where('is_active', true)->whereColumn('used_count', '<', 'max_uses')->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->get(),
            'seo' => ['title' => 'My account', 'robots' => 'noindex,nofollow'],
        ]);
    }

    public function addAddress(Request $request)
    {
        $data = $request->validate(['label' => 'nullable|string|max:40', 'city' => 'required|string|max:80', 'address' => 'required|string|min:10|max:500']);
        auth('customer')->user()->addresses()->create($data);

        return back()->with('status', 'Address saved.');
    }

    public function deleteAddress(int $id)
    {
        auth('customer')->user()->addresses()->whereKey($id)->delete();

        return back();
    }

    public function logout(Request $request)
    {
        auth('customer')->logout();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
