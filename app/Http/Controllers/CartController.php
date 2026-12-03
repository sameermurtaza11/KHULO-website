<?php

namespace App\Http\Controllers;

use App\Models\DeliveryRate;
use App\Models\Product;
use App\Services\ArtworkService;
use App\Services\CartService;
use App\Services\PricingEngine;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    public function show(CartService $cart)
    {
        $lines = $cart->lines();

        return view('cart.index', [
            'lines' => $lines, 'totals' => $cart->totals($lines), 'raw' => $cart->raw(),
            'cities' => DeliveryRate::active()->get(['city', 'slug']),
            'seo' => ['title' => 'Your cart', 'robots' => 'noindex,nofollow'],
        ]);
    }

    public function add(Request $request, CartService $cart, PricingEngine $engine)
    {
        $data = $request->validate(['product' => 'required|string', 'config' => 'required|string']);
        $product = Product::active()->where('slug', $data['product'])->where('type', 'custom')->firstOrFail();
        $input = PriceController::input((array) json_decode($data['config'], true));
        $q = $engine->quote($product, $input);
        if (! $q['ok']) {
            return back()->withErrors(['config' => $q['errors'][0] ?? 'Please request a quote for this configuration.']);
        }
        $cart->addCustom($product, $input);

        return redirect()->route('cart');
    }

    public function update(Request $request, string $id, CartService $cart)
    {
        $request->validate(['qty' => 'required|integer|min:1|max:'.PricingEngine::MAX_QTY]);
        $line = collect($cart->lines())->firstWhere('id', $id);
        abort_unless($line, 404);
        $min = $line['product']?->moq ?? 1;
        if ($line && $request->integer('qty') < $min) {
            return back()->withErrors(['qty' => "Minimum order for {$line['name']} is {$min} pcs."]);
        }
        $cart->updateQty($id, $request->integer('qty'));

        return back();
    }

    public function remove(string $id, CartService $cart)
    {
        $cart->remove($id);

        return back();
    }

    public function artwork(Request $request, string $id, CartService $cart, ArtworkService $artwork)
    {
        abort_unless(isset($cart->raw()['items'][$id]), 404);
        $mode = $request->input('mode', 'upload');
        if ($mode === 'later') {
            $cart->setArtwork($id, 'later');

            return back()->with('status', 'No problem — you can send your design later on WhatsApp or from your order page.');
        }
        $request->validate(['artwork' => 'required|file'], ['artwork.required' => 'Choose a file to upload.']);
        try {
            $meta = $artwork->storeArtwork($request->file('artwork'), 'artwork-tmp/'.session()->getId());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->with('artwork_item', $id);
        }
        $cart->setArtwork($id, 'upload', $meta);
        session()->flash('track_events', [['name' => 'artwork_uploaded', 'params' => ['where' => 'cart']]]);

        return back()->with('status', 'Artwork uploaded. We will check it and send a proof within 24 hours of your order.');
    }

    public function coupon(Request $request, CartService $cart)
    {
        $cart->setCoupon($request->input('coupon'), $request->input('referral'));
        $totals = $cart->totals();
        if ($totals['coupon_error']) {
            return back()->withErrors(['coupon' => $totals['coupon_error']]);
        }

        return back()->with('status', $totals['coupon_label'] ? 'Code applied: '.$totals['coupon_label'] : 'Code removed.');
    }

    public function city(Request $request, CartService $cart)
    {
        $request->validate(['city' => 'nullable|exists:delivery_rates,slug']);
        $cart->setCity($request->input('city'));

        return back();
    }
}
