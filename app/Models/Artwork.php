<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;

class Artwork extends Model
{
    protected $guarded = [];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function item()
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    /** Private files are only ever served via short-lived signed URLs. */
    public function signedUrl(int $minutes = 30, bool $inline = false): string
    {
        return URL::temporarySignedRoute('artwork.file', now()->addMinutes($minutes), ['artwork' => $this->id] + ($inline ? ['inline' => 1] : []));
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime, 'image/') && $this->mime !== 'image/svg+xml';
    }
}
