<?php

namespace App\Filament\Resources;

use App\Filament\Actions\PriceTableActions;
use App\Filament\Concerns\RoleGated;
use App\Filament\Resources\AddonResource\Pages;
use App\Models\Addon;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class AddonResource extends Resource
{
    use RoleGated;

    protected static string $area = 'prices';

    protected static ?string $model = Addon::class;

    protected static ?string $navigationIcon = 'heroicon-o-plus-circle';

    protected static ?string $navigationGroup = 'Catalog & prices';

    protected static ?string $navigationLabel = 'Add-ons (stickers, tape, cards)';

    protected static ?int $navigationSort = 6;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->required()->live(onBlur: true)->afterStateUpdated(fn ($state, Forms\Set $set, ?Addon $record) => $record ? null : $set('slug', Str::slug($state))),
            Forms\Components\TextInput::make('slug')->required()->unique(ignoreRecord: true),
            Forms\Components\TextInput::make('description'),
            Forms\Components\Toggle::make('per_unit')->label('Price per piece (off = flat price)')->default(true),
            Forms\Components\TextInput::make('price')->numeric()->prefix('Rs')->required(),
            Forms\Components\TextInput::make('cost')->numeric()->prefix('Rs')->required(),
            Forms\Components\Select::make('product_ids')->label('Offered on products (empty = all)')->multiple()->options(fn () => Product::where('type', 'custom')->pluck('name', 'id')),
            Forms\Components\TextInput::make('sort')->numeric()->default(0),
            Forms\Components\Toggle::make('is_active')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('name')->searchable(),
            Tables\Columns\TextColumn::make('per_unit')->label('Type')->formatStateUsing(fn ($state) => $state ? 'per piece' : 'flat')->badge(),
            Tables\Columns\TextInputColumn::make('price')->type('number')->step('0.5'),
            Tables\Columns\TextInputColumn::make('cost')->type('number')->step('0.5'),
            Tables\Columns\ToggleColumn::make('is_active')->label('Active'),
        ])->headerActions([PriceTableActions::bulkPercent(), Tables\Actions\CreateAction::make()])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageAddons::route('/')];
    }
}
