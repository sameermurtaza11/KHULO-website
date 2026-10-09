<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $guarded = [];

    protected $casts = [
        'config' => 'array', 'unit_price' => 'decimal:2', 'line_total' => 'decimal:2', 'die_charge' => 'decimal:2',
        'addons_total' => 'decimal:2', 'cost_total' => 'decimal:2', 'is_printed' => 'boolean', 'is_sample_kit' => 'boolean',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function artworks()
    {
        return $this->hasMany(Artwork::class);
    }

    public function total(): float
    {
        return (float) $this->line_total + (float) $this->die_charge + (float) $this->addons_total;
    }

    /** Human-readable one-liner of the chosen options. */
    public function summary(): string
    {
        $c = $this->config;
        $parts = array_filter([
            $c['size_label'] ?? null,
            $c['material_label'] ?? null,
            $c['print_label'] ?? null,
            ! empty($c['finish_label']) && ($c['finish'] ?? 'none') !== 'none' ? $c['finish_label'] : null,
        ]);
        if (! empty($c['addon_labels'])) {
            $parts[] = '+ '.implode(', ', $c['addon_labels']);
        }

        return implode(' · ', $parts);
    }
}
