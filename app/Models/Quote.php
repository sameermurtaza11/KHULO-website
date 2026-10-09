<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Quote extends Model
{
    use Auditable;

    public const STATUSES = ['draft' => 'Saved (draft)', 'new' => 'New', 'quoted' => 'Quoted', 'accepted' => 'Accepted', 'lost' => 'Lost', 'expired' => 'Expired'];

    protected $guarded = [];

    protected $casts = [
        'config' => 'array', 'pricing' => 'array', 'quote_lines' => 'array', 'utm' => 'array',
        'deadline' => 'date', 'valid_until' => 'date', 'accepted_at' => 'datetime', 'quoted_total' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (Quote $q) {
            $q->token ??= Str::random(40);
            $q->reference ??= static::nextReference();
        });
    }

    public static function nextReference(): string
    {
        do {
            $ref = 'QT-'.now()->format('ym').'-'.strtoupper(Str::random(4));
        } while (static::where('reference', $ref)->exists());

        return $ref;
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function url(): string
    {
        return route('quote.show', $this->token);
    }

    public function isExpired(): bool
    {
        return $this->valid_until && $this->valid_until->endOfDay()->isPast();
    }

    /** Amount the customer sees: admin quote for RFQs, engine total for saved quotes. */
    public function displayTotal(): ?float
    {
        if ($this->quoted_total !== null) {
            return (float) $this->quoted_total;
        }

        return $this->pricing['total'] ?? null;
    }
}
