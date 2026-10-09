<?php

namespace App\Filament\Resources\OrderResource\RelationManagers;

use App\Models\PurchaseOrder;
use App\Models\Supplier;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class PurchaseOrdersRelationManager extends RelationManager
{
    protected static string $relationship = 'purchaseOrders';

    protected static ?string $title = 'Supplier POs';

    public static function canViewForRecord(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->hasRole('owner', 'ops') ?? false;
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('supplier_id')->options(fn () => Supplier::where('is_active', true)->pluck('name', 'id'))->required()->searchable(),
            Forms\Components\TextInput::make('cost')->numeric()->prefix('Rs')->required()->helperText('What the supplier charges for this job.'),
            Forms\Components\Select::make('status')->options(PurchaseOrder::STATUSES)->default('draft')->required(),
            Forms\Components\DatePicker::make('expected_date'),
            Forms\Components\Textarea::make('notes')->columnSpanFull(),
            Forms\Components\Textarea::make('quality_notes')->label('Quality notes (GSM / size defects)')->columnSpanFull(),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('number')->weight('bold'),
            Tables\Columns\TextColumn::make('supplier.name'),
            Tables\Columns\TextColumn::make('cost')->money('PKR'),
            Tables\Columns\TextColumn::make('status')->badge(),
            Tables\Columns\TextColumn::make('expected_date')->date('j M'),
        ])->headerActions([
            Tables\Actions\CreateAction::make()->mutateFormDataUsing(function (array $data) {
                $data['number'] = 'PO-'.now()->format('ym').'-'.str_pad((string) (PurchaseOrder::count() + 1), 4, '0', STR_PAD_LEFT);

                return $data;
            }),
        ])->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()]);
    }
}
