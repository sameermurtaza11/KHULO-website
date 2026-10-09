<?php

namespace App\Http\Controllers;

use App\Models\Artwork;
use Illuminate\Support\Facades\Storage;

/** Private files are only reachable through short-lived signed URLs. */
class ArtworkController extends Controller
{
    public function file(Artwork $artwork)
    {
        abort_unless(Storage::disk('local')->exists($artwork->path), 404);
        $inline = request()->boolean('inline') && in_array($artwork->mime, ['application/pdf', 'image/png', 'image/jpeg', 'image/svg+xml', 'image/webp'], true);
        $headers = [
            'Content-Type' => $artwork->mime,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self' data:; style-src 'unsafe-inline'; sandbox",
            'Cache-Control' => 'private, max-age=600',
        ];

        return Storage::disk('local')->response($artwork->path, $artwork->original_name, $headers, $inline ? 'inline' : 'attachment');
    }

    /** Payment screenshots (admin only, signed). */
    public function payment(\App\Models\Payment $payment)
    {
        abort_unless($payment->screenshot_path && Storage::disk('local')->exists($payment->screenshot_path), 404);

        return Storage::disk('local')->response($payment->screenshot_path, basename($payment->screenshot_path), ['X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "default-src 'none'; sandbox"], 'inline');
    }

    /** RFQ attachment (admin only, signed). */
    public function quoteFile(\App\Models\Quote $quote)
    {
        abort_unless($quote->artwork_path && Storage::disk('local')->exists($quote->artwork_path), 404);

        return Storage::disk('local')->response($quote->artwork_path, $quote->artwork_name ?? 'file', ['X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "default-src 'none'; sandbox"], 'attachment');
    }
}
