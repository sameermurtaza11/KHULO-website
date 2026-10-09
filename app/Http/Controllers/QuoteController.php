<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\DeliveryRate;
use App\Models\Product;
use App\Models\Quote;
use App\Services\ArtworkService;
use App\Services\CartService;
use App\Services\NotificationService;
use App\Services\OrderService;
use App\Services\PricingEngine;
use App\Support\Antispam;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class QuoteController extends Controller
{
    public function create(Request $request)
    {
        return view('quotes.create', [
            'products' => Product::active()->where('type', 'custom')->get(['name', 'slug']),
            'cities' => DeliveryRate::active()->get(['city', 'slug']),
            'prefill' => $request->only(['product', 'qty', 'city']),
            'seo' => ['title' => 'Get a Custom Packaging Quote — reply within hours', 'description' => 'Bulk or custom packaging? Tell us what you need in 5 quick fields and get a PDF quote from KHULO.'],
        ]);
    }

    public function store(Request $request, ArtworkService $artwork, NotificationService $notify)
    {
        Antispam::validate($request);
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'phone' => ['required', 'string', fn ($a, $v, $fail) => Customer::isValidPhone($v) ?: $fail('Enter a valid mobile number like 0300-1234567.')],
            'product' => 'required|string|max:120',
            'quantity' => 'required|integer|min:1|max:1000000',
            'city' => 'required|string|max:80',
            'email' => 'nullable|email|max:120',
            'deadline' => 'nullable|date|after_or_equal:today',
            'budget' => 'nullable|string|max:60',
            'notes' => 'nullable|string|max:2000',
            'file' => 'nullable|file',
        ]);

        $file = null;
        if ($request->hasFile('file')) {
            $file = $artwork->storeArtwork($request->file('file'), 'quote-files/'.now()->format('Ym'), 'file');
        }
        $product = Product::where('slug', $data['product'])->first();
        $phone = Customer::normalizePhone($data['phone']);

        $quote = Quote::create([
            'source' => 'rfq', 'status' => 'new', 'name' => $data['name'], 'phone' => $phone, 'email' => $data['email'] ?? null, 'city' => $data['city'],
            'product_id' => $product?->id, 'product_label' => $product?->name ?? $data['product'], 'quantity' => $data['quantity'],
            'deadline' => $data['deadline'] ?? null, 'budget' => $data['budget'] ?? null, 'notes' => $data['notes'] ?? null,
            'artwork_path' => $file['path'] ?? null, 'artwork_name' => $file['original_name'] ?? null,
            'utm' => session('khulo.utm'),
            'customer_id' => Customer::where('phone', $phone)->value('id'),
        ]);

        $notify->toCustomer('rfq_received', $quote);
        $notify->toAdmin("New quote request {$quote->reference}", "{$quote->name} · {$quote->product_label} × {$quote->quantity} · {$quote->city}", url('/admin/quotes/'.$quote->id.'/edit'));
        session()->flash('track_events', [['name' => 'rfq_submitted', 'params' => ['product' => $quote->product_label, 'quantity' => $quote->quantity]]]);

        return redirect()->route('quote.thanks', $quote->token);
    }

    public function thanks(string $token)
    {
        $quote = Quote::where('token', $token)->firstOrFail();

        return view('quotes.thanks', ['quote' => $quote, 'seo' => ['title' => 'Quote request received', 'robots' => 'noindex,nofollow']]);
    }

    /** Save a configurator state as a shareable quote link (valid for N days). */
    public function saveFromConfigurator(Request $request, PricingEngine $engine)
    {
        $product = Product::active()->where('slug', (string) $request->input('product'))->where('type', 'custom')->firstOrFail();
        $q = $engine->quote($product, PriceController::input($request->all()));
        abort_unless($q['ok'], 422, $q['errors'][0] ?? 'This configuration needs a manual quote.');

        $quote = Quote::create([
            'source' => 'configurator', 'status' => 'draft', 'product_id' => $product->id, 'product_label' => $product->name,
            'config' => $q['config'], 'pricing' => $engine->publicView($q), 'quantity' => $q['qty'], 'city' => $q['delivery_city'],
            'valid_until' => $q['valid_until'], 'utm' => session('khulo.utm'),
        ]);

        return response()->json(['reference' => $quote->reference, 'url' => $quote->url(), 'pdf_url' => route('quote.pdf', $quote->token), 'valid_until' => $quote->valid_until->format('j M Y')]);
    }

    public function show(string $token, PricingEngine $engine)
    {
        $quote = Quote::with('product')->where('token', $token)->firstOrFail();
        $expired = $quote->isExpired();
        if ($expired && in_array($quote->status, ['draft', 'quoted', 'new'], true) && $quote->status !== 'new') {
            $quote->update(['status' => 'expired']);
        }

        return view('quotes.show', [
            'quote' => $quote, 'expired' => $expired,
            'cities' => DeliveryRate::active()->get(['city', 'slug']),
            'seo' => ['title' => 'Your quote '.$quote->reference, 'robots' => 'noindex,nofollow'],
        ]);
    }

    public function pdf(string $token)
    {
        $quote = Quote::with('product')->where('token', $token)->firstOrFail();

        return Pdf::loadView('pdf.quote', ['quote' => $quote])->setPaper('a4')->stream('KHULO-quote-'.$quote->reference.'.pdf');
    }

    public function accept(Request $request, string $token, OrderService $orders)
    {
        $quote = Quote::where('token', $token)->firstOrFail();
        abort_unless($quote->source === 'rfq' && $quote->status === 'quoted' && ! $quote->isExpired(), 403, 'This quote can no longer be accepted online. Please contact us.');
        $data = $request->validate([
            'address' => 'required|string|min:10|max:500',
            'city' => 'required|string|exists:delivery_rates,slug',
            'payment_method' => 'required|in:bank,raast,jazzcash,easypaisa',
        ]);
        $order = $orders->fromQuote($quote, $data['address'], DeliveryRate::where('slug', $data['city'])->value('city'), $data['payment_method']);

        return redirect()->route('order.success', $order->token);
    }

    public function addToCart(string $token, CartService $cart, PricingEngine $engine)
    {
        $quote = Quote::with('product')->where('token', $token)->firstOrFail();
        abort_unless($quote->source === 'configurator' && $quote->product, 404);
        $cfg = $quote->config;
        $input = [
            'size' => $cfg['size'], 'custom' => $cfg['custom'] ?? null, 'material' => $cfg['material'], 'print' => $cfg['print'], 'finish' => $cfg['finish'],
            'qty' => $cfg['qty'], 'addons' => $cfg['addons'] ?? [], 'rush' => $cfg['rush'] ?? false,
        ];
        if (! $engine->quote($quote->product, $input)['ok']) {
            return redirect($quote->product->url())->withErrors(['config' => 'This configuration is no longer available — please choose again.']);
        }
        $cart->addCustom($quote->product, $input);

        return redirect()->route('cart')->with('status', 'Added to your cart at today\'s prices.');
    }
}
