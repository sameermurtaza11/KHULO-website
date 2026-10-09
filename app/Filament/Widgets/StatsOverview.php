<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Models\Quote;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $heading = 'Today at a glance';

    protected function getStats(): array
    {
        $today = Order::whereDate('created_at', today());
        $active = Order::where('status', '!=', 'cancelled');
        $month = (clone $active)->where('created_at', '>=', now()->subDays(30))->get();
        $stats = [
            Stat::make("Today's orders", (clone $today)->count())->description('Quotes today: '.Quote::whereDate('created_at', today())->where('source', '!=', 'configurator')->count().' · new in inbox: '.Quote::where('status', 'new')->count())->color('primary'),
            Stat::make('Pending advances', Order::where('advance_required', '>', 0)->whereColumn('paid_total', '<', 'advance_required')->where('status', '!=', 'cancelled')->count())->description(rs(Order::where('advance_required', '>', 0)->whereColumn('paid_total', '<', 'advance_required')->where('status', '!=', 'cancelled')->get()->sum(fn ($o) => $o->advance_required - $o->paid_total)).' to collect')->color('danger'),
            Stat::make('Proofs pending', Order::where('status', 'proof_sent')->count())->description('Waiting for customer · '.Order::where('status', 'artwork_review')->count().' need a proof from you')->color('warning'),
            Stat::make('Due deliveries (3 days)', Order::whereNotIn('status', ['delivered', 'cancelled'])->whereBetween('expected_ship_date', [today(), today()->addDays(3)])->count())->description('Overdue: '.Order::whereNotIn('status', ['delivered', 'cancelled'])->whereDate('expected_ship_date', '<', today())->count())->color('info'),
        ];
        if (auth()->user()?->isOwner()) {
            $rev = $month->sum(fn (Order $o) => $o->total - $o->tax_total - $o->delivery_fee);
            $cost = $month->sum(fn (Order $o) => $o->effectiveCost());
            $stats[] = Stat::make('Revenue (30 days)', rs($rev))->description($month->count().' orders')->color('success');
            $stats[] = Stat::make('Gross margin (30 days)', rs($rev - $cost))->description($rev > 0 ? round(($rev - $cost) / $rev * 100, 1).'% of revenue' : '—')->color(($rev > 0 && ($rev - $cost) / $rev * 100 < (float) setting('margin_target', 20)) ? 'danger' : 'success');
        }

        return $stats;
    }
}
