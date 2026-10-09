<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Review;
use App\Services\ArtworkService;
use App\Services\CartService;
use App\Services\OrderService;
use App\Support\Antispam;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function success(string $token)
    {
        $order = Order::with(['items', 'payments'])->where('token', $token)->firstOrFail();

        return view('orders.success', [
            'order' => $order,
            'payment' => $order->payments->where('type', 'advance')->first() ?? $order->payments->first(),
            'seo' => ['title' => 'Order '.$order->number, 'robots' => 'noindex,nofollow'],
        ]);
    }

    public function uploadPayment(Request $request, string $token, ArtworkService $files, OrderService $orders)
    {
        $order = Order::where('token', $token)->firstOrFail();
        $data = $request->validate([
            'txn_id' => 'nullable|string|max:60',
            'screenshot' => 'nullable|file',
        ]);
        if (! filled($data['txn_id'] ?? null) && ! $request->hasFile('screenshot')) {
            return back()->withErrors(['screenshot' => 'Upload the payment screenshot or enter the transaction ID.']);
        }
        $payment = $order->payments()->where('status', '!=', 'verified')->orderBy('id')->first()
            ?? $order->payments()->create(['type' => 'advance', 'method' => $order->payment_method->value, 'amount' => max($order->advance_required, 1), 'status' => 'pending']);
        $meta = $request->hasFile('screenshot') ? $files->storeReceipt($request->file('screenshot'), 'payments/'.$order->number) : null;
        $orders->attachProofUpload($order, $payment, $data['txn_id'] ?? null, $meta);

        return back()->with('status', 'Thank you! We received your payment details and will verify them shortly.');
    }

    public function uploadArtwork(Request $request, string $token, ArtworkService $files)
    {
        $order = Order::with('items')->where('token', $token)->firstOrFail();
        $request->validate(['item' => 'required|integer', 'artwork' => 'required|file']);
        $item = $order->items->firstWhere('id', $request->integer('item'));
        abort_unless($item, 404);
        $last = $order->artworks()->where('order_item_id', $item->id)->where('kind', 'customer')->max('version') ?? 0;
        $meta = $files->storeArtwork($request->file('artwork'), 'artwork/'.$order->number);
        $order->artworks()->where('order_item_id', $item->id)->where('kind', 'customer')->update(['status' => 'superseded']);
        $order->artworks()->create($meta + ['order_item_id' => $item->id, 'customer_id' => $order->customer_id, 'kind' => 'customer', 'version' => $last + 1, 'status' => 'pending']);
        $item->update(['artwork_mode' => 'upload']);
        if ($order->status->value === 'received') {
            $order->setStatus(\App\Enums\OrderStatus::ArtworkReview, 'Artwork uploaded by customer');
        }
        session()->flash('track_events', [['name' => 'artwork_uploaded', 'params' => ['where' => 'order']]]);

        return back()->with('status', 'Artwork received — we will send a proof within 24 hours.');
    }

    public function trackForm(Request $request)
    {
        return view('orders.track', ['order' => null, 'prefill' => $request->query('number'), 'seo' => ['title' => 'Track your order', 'description' => 'Enter your order number and phone number to see where your KHULO order is.']]);
    }

    public function trackLookup(Request $request)
    {
        $data = $request->validate(['number' => 'required|string|max:30', 'phone' => 'required|string|max:20']);
        $order = Order::where('number', strtoupper(trim($data['number'])))->first();
        if (! $order || $order->phone !== Customer::normalizePhone($data['phone'])) {
            return back()->withInput()->withErrors(['number' => 'We could not find an order with those details. Check the order number from your confirmation message and the phone number you used.']);
        }

        return redirect()->route('track.show', $order->token);
    }

    public function trackShow(string $token)
    {
        $order = Order::with(['items', 'history', 'artworks'])->where('token', $token)->firstOrFail();

        return view('orders.track', [
            'order' => $order, 'prefill' => null,
            'seo' => ['title' => 'Order '.$order->number.' status', 'robots' => 'noindex,nofollow'],
        ]);
    }

    public function review(Request $request, string $token)
    {
        $order = Order::where('token', $token)->where('status', 'delivered')->firstOrFail();
        abort_if($order->reviews()->exists(), 403, 'You have already reviewed this order.');
        Antispam::validate($request);
        $data = $request->validate(['rating' => 'required|integer|min:1|max:5', 'title' => 'nullable|string|max:120', 'body' => 'required|string|max:1500']);
        Review::create($data + [
            'order_id' => $order->id, 'customer_id' => $order->customer_id, 'product_id' => $order->items()->value('product_id'),
            'name' => \Illuminate\Support\Str::of($order->name)->before(' ')->toString(), 'status' => 'pending',
        ]);

        return back()->with('status', 'Thank you! Your review will appear after a quick check.');
    }

    public function invoice(Order $order)
    {
        $order->load(['items', 'payments']);

        return Pdf::loadView('pdf.invoice', ['order' => $order])->setPaper('a4')->stream('KHULO-invoice-'.$order->number.'.pdf');
    }

    public function reorder(string $token, OrderService $orders)
    {
        $order = Order::with('items.product')->where('token', $token)->firstOrFail();
        $added = $orders->reorder($order);

        return redirect()->route('cart')->with('status', $added ? "We added {$added} item(s) from {$order->number} at today's prices. Your saved artwork is attached." : 'Those items are no longer available — please choose again.');
    }
}
