<?php

namespace App\Filament\Resources\OrderResource\RelationManagers;

use App\Enums\OrderStatus;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class HistoryRelationManager extends RelationManager
{
    protected static string $relationship = 'history';

    protected static ?string $title = 'Status history & proof log';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            Tables\Columns\TextColumn::make('created_at')->dateTime('j M Y, g:i a'),
            Tables\Columns\TextColumn::make('status')->badge()->color(fn (OrderStatus $state) => $state->color())->formatStateUsing(fn (OrderStatus $state) => $state->label()),
            Tables\Columns\TextColumn::make('note'),
            Tables\Columns\TextColumn::make('user.name')->label('By')->default('Customer / system'),
        ]);
    }
}
