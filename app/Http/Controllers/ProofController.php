<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class ProofController extends Controller
{
    public function show(string $token)
    {
        $order = Order::with(['items', 'proofEvents'])->where('token', $token)->firstOrFail();
        $proof = $order->latestProof();

        return view('proofs.show', [
            'order' => $order, 'proof' => $proof,
            'history' => $order->artworks()->where('kind', 'proof')->orderByDesc('version')->get(),
            'seo' => ['title' => 'Approve your proof — '.$order->number, 'robots' => 'noindex,nofollow'],
        ]);
    }

    public function approve(Request $request, string $token, NotificationService $notify)
    {
        $order = Order::where('token', $token)->firstOrFail();
        $proof = $order->latestProof();
        abort_unless($proof && $proof->status === 'pending', 403, 'There is no proof waiting for your approval.');
        $request->validate(['confirm' => 'accepted'], ['confirm.accepted' => 'Please tick the box to confirm you checked the proof.']);

        $proof->update(['status' => 'approved']);
        $order->proofEvents()->create(['artwork_id' => $proof->id, 'action' => 'approved', 'ip' => $request->ip(), 'user_agent' => substr((string) $request->userAgent(), 0, 250)]);
        $order->setStatus(OrderStatus::Approved, 'Customer approved proof v'.$proof->version);
        $notify->toAdmin("Proof approved — {$order->number}", "{$order->name} approved proof v{$proof->version}. Ready for production.", url('/admin/orders/'.$order->id.'/edit'));
        session()->flash('track_events', [['name' => 'proof_approved', 'params' => ['order' => $order->number]]]);

        return redirect()->route('proof.show', $token)->with('status', 'Approved — thank you! Your order moves to production now.');
    }

    public function changes(Request $request, string $token, NotificationService $notify)
    {
        $order = Order::where('token', $token)->firstOrFail();
        $proof = $order->latestProof();
        abort_unless($proof && $proof->status === 'pending', 403, 'There is no proof waiting for your approval.');
        $data = $request->validate(['comment' => 'required|string|min:5|max:2000'], ['comment.required' => 'Please tell us what to change.', 'comment.min' => 'Please tell us a bit more about the change.']);

        $proof->update(['status' => 'changes_requested', 'comment' => $data['comment']]);
        $order->proofEvents()->create(['artwork_id' => $proof->id, 'action' => 'changes_requested', 'comment' => $data['comment'], 'ip' => $request->ip(), 'user_agent' => substr((string) $request->userAgent(), 0, 250)]);
        $order->setStatus(OrderStatus::ArtworkReview, 'Customer requested changes to proof v'.$proof->version);
        $notify->toAdmin("Changes requested — {$order->number}", "{$order->name}: {$data['comment']}", url('/admin/orders/'.$order->id.'/edit'));

        return redirect()->route('proof.show', $token)->with('status', 'Got it — we will send an updated proof soon.');
    }
}
