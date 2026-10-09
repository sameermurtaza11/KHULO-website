<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\DeliveryRate;
use App\Services\CartService;
use App\Services\OrderService;
use App\Support\Antispam;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CheckoutController extends Controller
{
    public function show(CartService $cart)
    {
        $lines = $cart->lines();
        if (! $lines) {
            return redirect()->route('cart');
        }
        $customer = auth('customer')->user();
        session()->flash('track_events', [['name' => 'checkout_started', 'params' => ['value' => $cart->totals($lines)['goods_total'], 'currency' => 'PKR']]]);

        return view('checkout.index', [
            'lines' => $lines, 'totals' => $cart->totals($lines), 'raw' => $cart->raw(),
            'cities' => DeliveryRate::active()->get(),
            'customer' => $customer,
            'seo' => ['title' => 'Checkout', 'robots' => 'noindex,nofollow'],
        ]);
    }

    public function store(Request $request, CartService $cart, OrderService $orders)
    {
        Antispam::validate($request);
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'phone' => ['required', 'string', fn ($a, $v, $fail) => Customer::isValidPhone($v) ?: $fail('Enter a valid mobile number like 0300-1234567.')],
            'email' => 'nullable|email|max:120',
            'city' => ['required', Rule::exists('delivery_rates', 'slug')->where('is_active', true)],
            'address' => 'required|string|min:10|max:500',
            'notes' => 'nullable|string|max:1000',
            'payment_method' => 'required|string',
        ], [
            'address.min' => 'Please enter your full address so our rider can find you.',
            'city.required' => 'Please choose your city.',
        ]);

        $order = $orders->placeFromCart($data, session('khulo.utm', []), app()->getLocale());
        session()->flash('track_events', [['name' => 'order_placed', 'params' => ['value' => (float) $order->total, 'currency' => 'PKR', 'transaction_id' => $order->number]]]);
        if (auth('customer')->guest() && $order->customer) {
            session(['khulo.last_customer' => $order->customer_id]);
        }

        return redirect()->route('order.success', $order->token);
    }
}
