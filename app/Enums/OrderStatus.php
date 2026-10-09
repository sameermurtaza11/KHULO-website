<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Received = 'received';
    case ArtworkReview = 'artwork_review';
    case ProofSent = 'proof_sent';
    case Approved = 'approved';
    case InProduction = 'in_production';
    case Qc = 'qc';
    case Dispatched = 'dispatched';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Received => 'Received',
            self::ArtworkReview => 'Artwork review',
            self::ProofSent => 'Proof sent',
            self::Approved => 'Approved',
            self::InProduction => 'In production',
            self::Qc => 'Quality check',
            self::Dispatched => 'Dispatched',
            self::Delivered => 'Delivered',
            self::Cancelled => 'Cancelled',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Received => 'gray',
            self::ArtworkReview, self::ProofSent => 'warning',
            self::Approved, self::InProduction, self::Qc => 'info',
            self::Dispatched => 'primary',
            self::Delivered => 'success',
            self::Cancelled => 'danger',
        };
    }

    /** Timeline shown to customers (cancelled excluded). */
    public static function timeline(): array
    {
        return [self::Received, self::ArtworkReview, self::ProofSent, self::Approved, self::InProduction, self::Qc, self::Dispatched, self::Delivered];
    }

    public function step(): int
    {
        $i = array_search($this, self::timeline(), true);

        return $i === false ? -1 : $i;
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all();
    }
}
