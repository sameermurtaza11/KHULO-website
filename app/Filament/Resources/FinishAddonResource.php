<?php

namespace App\Filament\Resources;

use App\Filament\Actions\PriceTableActions;
use App\Filament\Concerns\RoleGated;
use App\Filament\Resources\FinishAddonResource\Pages;
use App\Models\FinishAddon;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class FinishAddonResource extends Resource
{
    use RoleGated;

    protected static string $area = 'prices';

    protected static ?string $model = FinishAddon::class;

    protected static ?string $navigationIcon = 'heroicon-o-sparkles';

    protected static ?string $navigationGroup = 'Catalog & prices';

    protected static ?string $navigationLabel = 'Finishes (lamination)';

    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('product_id')->relationship('product', 'name')->required(),
            Forms\Components\Select::make('type')->options(FinishAddon::TYPES)->required(),
            Forms\Components\TextInput::make('qty_min')->label('Qty tier (from)')->numeric()->required(),
            Forms\Components\TextInput::make('price')->label('Sell / piece')->numeric()->prefix('Rs')->required(),
            Forms\Components\TextInput::make('cost')->label('Cost / piece')->numeric()->prefix('Rs')->required(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('product_id')->columns([
            Tables\Columns\TextColumn::make('product.name')->sortable()->searchable(),
            Tables\Columns\TextColumn::make('type')->formatStateUsing(fn ($state) => FinishAddon::TYPES[$state] ?? $state)->badge(),
            Tables\Columns\TextColumn::make('qty_min')->label('Qty from')->sortable(),
            Tables\Columns\TextInputColumn::make('price')->type('number')->step('0.5'),
            Tables\Columns\TextInputColumn::make('cost')->type('number')->step('0.5'),
        ])->filters([Tables\Filters\SelectFilter::make('product_id')->relationship('product', 'name')])
            ->headerActions([PriceTableActions::bulkPercent(), Tables\Actions\CreateAction::make()])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()])->paginated([25, 50, 100]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageFinishAddons::route('/')];
    }
}
