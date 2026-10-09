<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Resources\OrderResource;
use App\Models\Order;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestOrders extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Orders needing attention';

    public function table(Table $table): Table
    {
        return $table
            ->query(Order::query()->whereNotIn('status', ['delivered', 'cancelled'])->orderBy('expected_ship_date')->limit(10))
            ->paginated(false)
            ->columns([
                Tables\Columns\TextColumn::make('number')->weight('bold'),
                Tables\Columns\TextColumn::make('name')->description(fn (Order $record) => $record->city),
                Tables\Columns\TextColumn::make('status')->badge()->color(fn (OrderStatus $state) => $state->color())->formatStateUsing(fn (OrderStatus $state) => $state->label()),
                Tables\Columns\TextColumn::make('total')->money('PKR'),
                Tables\Columns\TextColumn::make('expected_ship_date')->label('Due')->date('j M')->color(fn ($state) => $state && $state->isPast() ? 'danger' : null),
            ])
            ->actions([Tables\Actions\Action::make('open')->url(fn (Order $record) => OrderResource::getUrl('edit', ['record' => $record]))]);
    }
}
