<?php

namespace App\Filament\Resources;

use App\Filament\Actions\PriceTableActions;
use App\Filament\Concerns\RoleGated;
use App\Filament\Resources\DieChargeResource\Pages;
use App\Models\DieCharge;
use App\Models\ProductSize;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class DieChargeResource extends Resource
{
    use RoleGated;

    protected static string $area = 'prices';

    protected static ?string $model = DieCharge::class;

    protected static ?string $navigationIcon = 'heroicon-o-scissors';

    protected static ?string $navigationGroup = 'Catalog & prices';

    protected static ?string $navigationLabel = 'Die / plate charges';

    protected static ?int $navigationSort = 5;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('product_id')->relationship('product', 'name')->required()->live(),
            Forms\Components\Select::make('product_size_id')->label('Size')->options(fn (Forms\Get $get) => ProductSize::where('product_id', $get('product_id'))->pluck('label', 'id'))->placeholder('Custom size (outside presets)')->helperText('Leave empty for the charge used on custom sizes.'),
            Forms\Components\TextInput::make('amount')->label('Charge (sell)')->numeric()->prefix('Rs')->required(),
            Forms\Components\TextInput::make('cost')->label('Your cost')->numeric()->prefix('Rs')->required(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('product_id')->columns([
            Tables\Columns\TextColumn::make('product.name')->sortable()->searchable(),
            Tables\Columns\TextColumn::make('size.label')->label('Size')->default('Custom size'),
            Tables\Columns\TextInputColumn::make('amount')->label('Charge')->type('number'),
            Tables\Columns\TextInputColumn::make('cost')->type('number'),
        ])->filters([Tables\Filters\SelectFilter::make('product_id')->relationship('product', 'name')])
            ->headerActions([PriceTableActions::bulkPercent(['amount' => 'Charge', 'cost' => 'Cost']), Tables\Actions\CreateAction::make()])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageDieCharges::route('/')];
    }
}
