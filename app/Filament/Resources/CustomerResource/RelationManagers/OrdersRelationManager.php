<?php

namespace App\Filament\Resources\CustomerResource\RelationManagers;

use App\Enums\OrderStatus;
use App\Filament\Resources\OrderResource;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class OrdersRelationManager extends RelationManager
{
    protected static string $relationship = 'orders';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->columns([
            Tables\Columns\TextColumn::make('number')->weight('bold'),
            Tables\Columns\TextColumn::make('created_at')->date('j M Y'),
            Tables\Columns\TextColumn::make('status')->badge()->color(fn (OrderStatus $state) => $state->color())->formatStateUsing(fn (OrderStatus $state) => $state->label()),
            Tables\Columns\TextColumn::make('total')->money('PKR'),
        ])->actions([Tables\Actions\Action::make('open')->label('Open')->url(fn ($record) => OrderResource::getUrl('edit', ['record' => $record]))]);
    }
}
