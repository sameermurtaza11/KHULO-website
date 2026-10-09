<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\RoleGated;
use App\Filament\Resources\PurchaseOrderResource\Pages;
use App\Models\PurchaseOrder;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PurchaseOrderResource extends Resource
{
    use RoleGated;

    protected static string $area = 'suppliers';

    protected static ?string $model = PurchaseOrder::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationGroup = 'Operations';

    protected static ?int $navigationSort = 2;


    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('number')->default(fn () => 'PO-'.now()->format('ym').'-'.str_pad((string) (PurchaseOrder::count() + 1), 4, '0', STR_PAD_LEFT))->required()->unique(ignoreRecord: true),
            Forms\Components\Select::make('order_id')->label('Customer order')->relationship('order', 'number')->searchable()->preload()->required(),
            Forms\Components\Select::make('supplier_id')->relationship('supplier', 'name')->required()->searchable()->preload(),
            Forms\Components\TextInput::make('cost')->numeric()->prefix('Rs')->required(),
            Forms\Components\Select::make('status')->options(PurchaseOrder::STATUSES)->required()->default('draft'),
            Forms\Components\DatePicker::make('expected_date'),
            Forms\Components\Textarea::make('notes')->columnSpanFull(),
            Forms\Components\Textarea::make('quality_notes')->label('Quality notes (GSM / size / print defects)')->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            Tables\Columns\TextColumn::make('number')->searchable()->weight('bold'),
            Tables\Columns\TextColumn::make('order.number')->label('Order')->searchable(),
            Tables\Columns\TextColumn::make('supplier.name'),
            Tables\Columns\TextColumn::make('cost')->money('PKR')->summarize(Tables\Columns\Summarizers\Sum::make()->money('PKR')),
            Tables\Columns\TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => PurchaseOrder::STATUSES[$state] ?? $state),
            Tables\Columns\TextColumn::make('expected_date')->date('j M'),
        ])->filters([
            Tables\Filters\SelectFilter::make('status')->options(PurchaseOrder::STATUSES),
            Tables\Filters\SelectFilter::make('supplier_id')->relationship('supplier', 'name'),
        ])->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManagePurchaseOrders::route('/')];
    }
}
