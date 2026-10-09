<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\RoleGated;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use Filament\Pages\Page;
use Illuminate\Support\Collection;

class Reports extends Page
{
    use RoleGated;

    protected static string $area = 'finance';

    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?string $navigationGroup = 'Reports';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.pages.reports';

    protected static ?string $title = 'Margin, P&L & cash-flow';

    public function getData(): array
    {
        $orders = Order::where('status', '!=', 'cancelled')->get();
        $net = fn (Order $o) => (float) $o->total - (float) $o->tax_total - (float) $o->delivery_fee;

        // Margin per product
        $products = OrderItem::with('order')->whereHas('order', fn ($query) => $query->where('status', '!=', 'cancelled'))->get()
            ->groupBy('product_name')->map(function (Collection $items, $name) {
                $rev = $items->sum(fn ($i) => $i->total());
                $cost = $items->sum('cost_total');

                return ['name' => $name, 'qty' => $items->sum('qty'), 'revenue' => $rev, 'cost' => $cost, 'margin' => $rev - $cost, 'pct' => $rev > 0 ? round(($rev - $cost) / $rev * 100, 1) : null];
            })->sortByDesc('revenue')->values();

        // Monthly P&L + cash-flow (last 6 months)
        $months = collect(range(5, 0))->map(fn ($i) => now()->subMonths($i)->startOfMonth());
        $pnl = $months->map(function ($m) use ($orders, $net) {
            $inMonth = $orders->filter(fn (Order $o) => $o->created_at->isSameMonth($m));
            $rev = $inMonth->sum($net);
            $cogs = $inMonth->sum(fn (Order $o) => $o->effectiveCost());
            $exp = (float) Expense::whereYear('spent_on', $m->year)->whereMonth('spent_on', $m->month)->sum('amount');
            $cashIn = (float) Payment::where('status', 'verified')->whereYear('paid_at', $m->year)->whereMonth('paid_at', $m->month)->sum('amount');

            return ['month' => $m->format('M Y'), 'orders' => $inMonth->count(), 'revenue' => $rev, 'cogs' => $cogs, 'gross' => $rev - $cogs, 'expenses' => $exp, 'net' => $rev - $cogs - $exp, 'cash_in' => $cashIn, 'cash_out' => $cogs + $exp, 'cash_net' => $cashIn - $cogs - $exp];
        });

        // Top customers
        $top = Customer::withCount(['orders as orders_count' => fn ($query) => $query->where('status', '!=', 'cancelled')])
            ->withSum(['orders as lifetime' => fn ($query) => $query->where('status', '!=', 'cancelled')], 'total')
            ->orderByDesc('lifetime')->limit(10)->get()->filter(fn ($c) => $c->orders_count > 0);

        // Reorder due: delivered 21–45 days ago, nothing newer
        $due = Order::with('customer')->where('status', 'delivered')->whereBetween('delivered_at', [now()->subDays(45), now()->subDays(21)])->get()
            ->filter(fn (Order $o) => ! Order::where('customer_id', $o->customer_id)->where('created_at', '>', $o->delivered_at)->exists());

        // Source attribution
        $sources = $orders->groupBy(fn (Order $o) => $o->utm['utm_source'] ?? 'direct')->map(fn ($g, $state) => ['source' => $state, 'orders' => $g->count(), 'revenue' => $g->sum($net)])->sortByDesc('revenue')->values();

        $recent = $orders->sortByDesc('created_at')->take(25)->map(fn (Order $o) => ['number' => $o->number, 'name' => $o->name, 'revenue' => $net($o), 'cost' => $o->effectiveCost(), 'margin' => $o->margin(), 'pct' => $o->marginPercent()]);

        return compact('products', 'pnl', 'top', 'due', 'sources', 'recent');
    }
}
