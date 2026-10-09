<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class Order extends Model
{
    use Auditable;

    protected $guarded = [];

    protected $casts = [
        'status' => OrderStatus::class,
        'payment_method' => PaymentMethod::class,
        'items_total' => 'decimal:2', 'die_total' => 'decimal:2', 'addons_total' => 'decimal:2',
        'delivery_fee' => 'decimal:2', 'discount_total' => 'decimal:2', 'tax_total' => 'decimal:2',
        'total' => 'decimal:2', 'advance_required' => 'decimal:2', 'paid_total' => 'decimal:2', 'cost_total' => 'decimal:2',
        'is_rush' => 'boolean', 'has_custom_print' => 'boolean', 'utm' => 'array',
        'expected_ship_date' => 'date', 'dispatched_at' => 'datetime', 'delivered_at' => 'datetime', 'reorder_reminded_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Order $o) {
            $o->token ??= Str::random(40);
            $o->number ??= static::nextNumber();
        });
        static::saving(function (Order $o) {
            if ($o->isDirty('status')) {
                if ($o->status === OrderStatus::Dispatched && ! $o->dispatched_at) {
                    $o->dispatched_at = now();
                }
                if ($o->status === OrderStatus::Delivered && ! $o->delivered_at) {
                    $o->delivered_at = now();
                }
            }
        });
        static::created(fn (Order $o) => $o->history()->create(['status' => $o->status->value, 'note' => 'Order placed']));
        static::updated(function (Order $o) {
            if ($o->wasChanged('status')) {
                $o->history()->create(['status' => $o->status->value, 'note' => $o->statusNote, 'user_id' => auth('web')->id()]);
                app(\App\Services\OrderLifecycle::class)->statusChanged($o);
            }
        });
    }

    /** Optional transient note recorded in the history when the status changes. */
    public ?string $statusNote = null;

    public static function nextNumber(): string
    {
        $prefix = 'KH-'.now()->format('ym').'-';
        $last = static::where('number', 'like', $prefix.'%')->orderByDesc('number')->value('number');
        $seq = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function quote()
    {
        return $this->belongsTo(Quote::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function artworks()
    {
        return $this->hasMany(Artwork::class);
    }

    public function proofEvents()
    {
        return $this->hasMany(ProofEvent::class)->latest();
    }

    public function history()
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('id');
    }

    public function purchaseOrders()
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public function notifications()
    {
        return $this->hasMany(NotificationLog::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function recalculatePaid(): void
    {
        $paid = $this->payments()->where('status', 'verified')->sum('amount');
        $this->forceFill(['paid_total' => $paid])->saveQuietly();
    }

    public function balanceDue(): float
    {
        return max(0, (float) $this->total - (float) $this->paid_total);
    }

    public function advancePaid(): bool
    {
        return (float) $this->paid_total >= (float) $this->advance_required;
    }

    public function paymentStatus(): string
    {
        if ($this->paid_total >= $this->total && $this->total > 0) {
            return 'paid';
        }
        if ($this->paid_total > 0) {
            return $this->advancePaid() ? 'advance_paid' : 'partial';
        }

        return $this->advance_required > 0 ? 'advance_pending' : 'cod';
    }

    /** Cost recorded at checkout, or the sum of supplier purchase orders for hand-quoted jobs. */
    public function effectiveCost(): float
    {
        return (float) $this->cost_total > 0 ? (float) $this->cost_total : (float) $this->purchaseOrders()->where('status', '!=', 'cancelled')->sum('cost');
    }

    public function margin(): float
    {
        return (float) $this->total - (float) $this->tax_total - (float) $this->delivery_fee - $this->effectiveCost();
    }

    public function marginPercent(): ?float
    {
        $rev = (float) $this->total - (float) $this->tax_total - (float) $this->delivery_fee;

        return $rev > 0 ? round($this->margin() / $rev * 100, 1) : null;
    }

    public function setStatus(OrderStatus $status, ?string $note = null, ?int $userId = null): void
    {
        if ($this->status === $status && ! $note) {
            return;
        }
        $this->statusNote = $note;
        $this->status = $status;
        $this->save();
    }

    public function trackUrl(): string
    {
        return route('track.show', $this->token);
    }

    public function proofUrl(): string
    {
        return route('proof.show', $this->token);
    }

    public function paymentUrl(): string
    {
        return route('order.success', $this->token);
    }

    public function invoiceUrl(): string
    {
        return URL::signedRoute('invoice', ['order' => $this->token]);
    }

    public function latestProof(): ?Artwork
    {
        return $this->artworks()->where('kind', 'proof')->where('status', '!=', 'superseded')->orderByDesc('version')->first();
    }
}
