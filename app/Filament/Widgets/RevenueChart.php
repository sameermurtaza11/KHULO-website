<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Filament\Widgets\ChartWidget;

class RevenueChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected static ?string $heading = 'Revenue — last 30 days';

    protected int|string|array $columnSpan = 'full';

    protected static ?string $maxHeight = '260px';

    public static function canView(): bool
    {
        return auth()->user()?->isOwner() ?? false;
    }

    protected function getData(): array
    {
        $days = collect(range(29, 0))->map(fn ($i) => today()->subDays($i));
        $orders = Order::where('status', '!=', 'cancelled')->where('created_at', '>=', today()->subDays(29))->get();

        return [
            'datasets' => [[
                'label' => 'Revenue (Rs)',
                'data' => $days->map(fn ($d) => $orders->filter(fn ($o) => $o->created_at->isSameDay($d))->sum(fn ($o) => $o->total - $o->tax_total - $o->delivery_fee))->all(),
                'borderColor' => '#C8935A', 'backgroundColor' => 'rgba(200,147,90,.2)', 'fill' => true, 'tension' => .3,
            ]],
            'labels' => $days->map(fn ($d) => $d->format('j M'))->all(),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
