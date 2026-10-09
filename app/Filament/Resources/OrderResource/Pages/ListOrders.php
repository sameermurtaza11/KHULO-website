<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Filament\Resources\OrderResource;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All'),
            'new' => Tab::make('New / artwork')->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', ['received', 'artwork_review']))->badge(\App\Models\Order::whereIn('status', ['received', 'artwork_review'])->count() ?: null),
            'proofs' => Tab::make('Awaiting proof approval')->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'proof_sent')),
            'production' => Tab::make('In production')->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', ['approved', 'in_production', 'qc'])),
            'dispatch' => Tab::make('Dispatched')->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'dispatched')),
            'done' => Tab::make('Delivered')->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'delivered')),
        ];
    }
}
