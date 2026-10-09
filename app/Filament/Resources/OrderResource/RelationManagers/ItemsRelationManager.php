<?php

namespace App\Filament\Resources\OrderResource\RelationManagers;

use App\Models\OrderItem;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $title = 'Items';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('product_name')->label('Product')->weight('bold')->description(fn (OrderItem $record) => $record->summary()),
            Tables\Columns\TextColumn::make('qty')->numeric(),
            Tables\Columns\TextColumn::make('unit_price')->money('PKR'),
            Tables\Columns\TextColumn::make('line_total')->money('PKR'),
            Tables\Columns\TextColumn::make('die_charge')->money('PKR')->label('Die'),
            Tables\Columns\TextColumn::make('addons_total')->money('PKR')->label('Add-ons'),
            Tables\Columns\TextColumn::make('cost_total')->money('PKR')->label('Cost')->visible(fn () => auth()->user()?->isOwner()),
            Tables\Columns\TextColumn::make('artwork_mode')->badge()->label('Artwork'),
        ]);
    }
}
