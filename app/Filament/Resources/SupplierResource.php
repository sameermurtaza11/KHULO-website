<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\RoleGated;
use App\Filament\Resources\SupplierResource\Pages;
use App\Models\Supplier;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class SupplierResource extends Resource
{
    use RoleGated;

    protected static string $area = 'suppliers';

    protected static ?string $model = Supplier::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $navigationGroup = 'Operations';

    protected static ?int $navigationSort = 1;


    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->required(),
            Forms\Components\TextInput::make('contact_name'),
            Forms\Components\TextInput::make('phone')->tel(),
            Forms\Components\TextInput::make('email')->email(),
            Forms\Components\TextInput::make('city'),
            Forms\Components\TextInput::make('specialties')->placeholder('Mailer boxes, courier bags…'),
            Forms\Components\TextInput::make('lead_time_days')->label('Usual lead time (days)')->numeric()->default(5),
            Forms\Components\Toggle::make('is_active')->default(true),
            Forms\Components\Textarea::make('quality_notes')->label('Quality notes (GSM / size defects / issues)')->columnSpanFull()->rows(4),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('name')->searchable()->weight('bold')->description(fn (Supplier $record) => $record->specialties),
            Tables\Columns\TextColumn::make('contact_name'),
            Tables\Columns\TextColumn::make('phone')->copyable(),
            Tables\Columns\TextColumn::make('city'),
            Tables\Columns\TextColumn::make('lead_time_days')->label('Lead time')->suffix(' days'),
            Tables\Columns\TextColumn::make('purchase_orders_count')->counts('purchaseOrders')->label('POs'),
            Tables\Columns\ToggleColumn::make('is_active')->label('Active'),
        ])->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageSuppliers::route('/')];
    }
}
