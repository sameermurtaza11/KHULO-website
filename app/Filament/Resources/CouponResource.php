<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\RoleGated;
use App\Filament\Resources\CouponResource\Pages;
use App\Models\Coupon;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class CouponResource extends Resource
{
    use RoleGated;

    protected static string $area = 'sales';

    protected static ?string $model = Coupon::class;

    protected static ?string $navigationIcon = 'heroicon-o-ticket';

    protected static ?string $navigationGroup = 'Sales';

    protected static ?int $navigationSort = 4;


    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('code')->required()->unique(ignoreRecord: true)->dehydrateStateUsing(fn ($state) => strtoupper(trim($state)))->helperText('Customers type this at the cart.'),
            Forms\Components\Select::make('type')->options(['fixed' => 'Fixed amount (Rs)', 'percent' => 'Percent (%)'])->required()->default('fixed'),
            Forms\Components\TextInput::make('value')->numeric()->required(),
            Forms\Components\TextInput::make('min_order')->label('Minimum order (Rs)')->numeric()->default(0),
            Forms\Components\TextInput::make('max_uses')->numeric()->default(1)->required(),
            Forms\Components\DateTimePicker::make('expires_at'),
            Forms\Components\Select::make('customer_id')->label('Only for customer (optional)')->relationship('customer', 'name')->searchable()->preload(),
            Forms\Components\Toggle::make('is_active')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            Tables\Columns\TextColumn::make('code')->searchable()->weight('bold')->copyable(),
            Tables\Columns\TextColumn::make('value')->formatStateUsing(fn ($state, Coupon $record) => $record->type === 'percent' ? $state.'%' : rs($state)),
            Tables\Columns\TextColumn::make('source')->badge(),
            Tables\Columns\TextColumn::make('customer.name')->placeholder('Anyone'),
            Tables\Columns\TextColumn::make('used')->state(fn (Coupon $record) => $record->used_count.' / '.$record->max_uses),
            Tables\Columns\TextColumn::make('expires_at')->date('j M Y')->placeholder('Never'),
            Tables\Columns\ToggleColumn::make('is_active')->label('Active'),
        ])->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageCoupons::route('/')];
    }
}
