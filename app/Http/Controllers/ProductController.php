<?php

namespace App\Http\Controllers;

use App\Models\DeliveryRate;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\Quote;
use App\Services\PricingEngine;
use App\Support\Dieline;
use App\Support\Seo;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index()
    {
        return view('products.index', [
            'products' => Product::active()->where('type', 'custom')->get(),
            'seo' => [
                'title' => 'Custom Packaging Products — Mailer Boxes, Courier Bags, Paper Bags',
                'description' => 'Browse all KHULO packaging: mailer boxes, courier bags, paper bags, pizza & cake boxes, stickers, tape and thank-you cards. Instant price from 50 pcs.',
                'jsonld' => [Seo::breadcrumbs([['Home', url('/')], ['Products', route('products')]])],
            ],
        ]);
    }

    public function show(Request $request, Product $product, PricingEngine $engine, ?DeliveryRate $city = null)
    {
        abort_unless($product->is_active && $product->type === 'custom', 404);

        $state = $engine->defaults($product);
        $state = array_replace($state, array_filter(PriceController::input($request->query()), fn ($v) => $v !== null && $v !== 0 && $v !== ''));
        if ($city) {
            $state['city'] = $city->slug;
        }
        if ($request->query('quote') && ($q = Quote::where('token', $request->query('quote'))->first()) && $q->config) {
            $state = array_replace($state, array_intersect_key($q->config, $state));
        }
        $quote = $engine->publicView($engine->quote($product, $state));
        if (! $quote['ok'] && empty($quote['config'])) { // bad query params: fall back to defaults
            $state = $engine->defaults($product);
            $quote = $engine->publicView($engine->quote($product, $state));
        }

        $title = $city ? "{$product->name} in {$city->city} — Instant Price, MOQ {$product->moq}" : ($product->meta_title ?: $product->name);
        $desc = $city ? "Order custom printed {$product->name} in {$city->city}. ".($city->same_day ? 'Same-day local delivery. ' : '')."MOQ from {$product->moq} pcs, instant online price." : ($product->meta_description ?: $product->short_description);

        return view('products.show', [
            'product' => $product->load(['sizes', 'materials']),
            'city' => $city,
            'options' => $engine->options($product),
            'state' => $state,
            'quote' => $quote,
            'faqs' => $product->faqs()->get()->whenEmpty(fn () => \App\Models\Faq::where('page', 'faq')->where('is_active', true)->orderBy('sort')->limit(5)->get()),
            'reviews' => $product->reviews()->latest()->limit(6)->get(),
            'seo' => [
                'title' => $title,
                'description' => $desc,
                'canonical' => $city ? url('/'.$product->slug.'-'.$city->slug) : url('/'.$product->slug),
                'image' => $product->image ? \App\Support\Img::url($product->image) : asset('images/og-default.png'),
                'jsonld' => [
                    Seo::product($product, $quote),
                    Seo::breadcrumbs(array_values(array_filter([['Home', url('/')], ['Products', route('products')], [$product->name, url('/'.$product->slug)], $city ? [$city->city, url('/'.$product->slug.'-'.$city->slug)] : null]))),
                ],
            ],
        ]);
    }

    public function template(Product $product, ProductSize $size)
    {
        abort_unless($size->product_id === $product->id && $product->is_active, 404);

        return response(Dieline::svg($product, $size), 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'attachment; filename="khulo-'.$product->slug.'-'.\Illuminate\Support\Str::slug($size->label).'-template.svg"',
        ]);
    }
}
