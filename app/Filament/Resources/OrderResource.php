<?php

namespace App\Filament\Resources;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Filament\Concerns\RoleGated;
use App\Filament\Resources\OrderResource\Pages;
use App\Filament\Resources\OrderResource\RelationManagers;
use App\Models\Order;
use App\Models\Supplier;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OrderResource extends Resource
{
    use RoleGated;

    protected static string $area = 'orders';

    protected static ?string $model = Order::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?string $navigationGroup = 'Sales';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'number';

    public static function getNavigationBadge(): ?string
    {
        $n = Order::whereIn('status', ['received', 'artwork_review'])->count();

        return $n ?: null;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return ! auth()->user()?->hasRole('sales');
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->isOwner() ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Status & logistics')->columns(3)->schema([
                Forms\Components\Select::make('status')->options(OrderStatus::options())->required()->native(false),
                Forms\Components\Select::make('supplier_id')->label('Supplier / job assigned to')->options(fn () => Supplier::where('is_active', true)->pluck('name', 'id'))->searchable(),
                Forms\Components\DatePicker::make('expected_ship_date'),
                Forms\Components\TextInput::make('courier')->placeholder('Leopards / TCS / PostEx / Rider'),
                Forms\Components\TextInput::make('tracking_no')->label('Tracking no.'),
                Forms\Components\TextInput::make('tracking_url')->url()->label('Tracking link'),
                Forms\Components\Toggle::make('is_rush')->label('Rush'),
                Forms\Components\Textarea::make('internal_notes')->columnSpanFull()->rows(3)->helperText('Only your team sees this.'),
            ]),
            Forms\Components\Section::make('Customer & delivery')->columns(2)->collapsible()->schema([
                Forms\Components\TextInput::make('name')->required(),
                Forms\Components\TextInput::make('phone')->tel()->required(),
                Forms\Components\TextInput::make('email')->email(),
                Forms\Components\TextInput::make('city')->required(),
                Forms\Components\Textarea::make('address')->required()->columnSpanFull(),
                Forms\Components\Textarea::make('notes')->label('Customer notes')->columnSpanFull(),
            ]),
            Forms\Components\Section::make('Money')->columns(4)->collapsible()->schema([
                Forms\Components\Select::make('payment_method')->options(PaymentMethod::options())->disabled(),
                Forms\Components\TextInput::make('total')->prefix('Rs')->disabled(),
                Forms\Components\TextInput::make('advance_required')->prefix('Rs')->disabled(),
                Forms\Components\TextInput::make('paid_total')->label('Verified paid')->prefix('Rs')->disabled(),
                Forms\Components\TextInput::make('items_total')->prefix('Rs')->disabled(),
                Forms\Components\TextInput::make('die_total')->prefix('Rs')->disabled(),
                Forms\Components\TextInput::make('delivery_fee')->prefix('Rs')->disabled(),
                Forms\Components\TextInput::make('discount_total')->prefix('Rs')->disabled(),
                Forms\Components\Placeholder::make('margin')->label('Gross margin')->content(fn (?Order $record) => $record ? rs($record->margin()).' ('.($record->marginPercent() ?? '—').'%)' : '—')
                    ->visible(fn () => auth()->user()?->isOwner()),
                Forms\Components\Placeholder::make('src')->label('Source')->content(fn (?Order $record) => $record?->utm ? collect($record->utm)->only(['utm_source', 'utm_medium', 'utm_campaign'])->filter()->implode(' / ') : 'direct'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('number')->label('Order')->searchable()->sortable()->weight('bold')->copyable(),
                Tables\Columns\TextColumn::make('created_at')->label('Placed')->since()->sortable()->tooltip(fn ($record) => $record->created_at->format('j M Y, g:i a')),
                Tables\Columns\TextColumn::make('name')->searchable()->description(fn ($record) => $record->phone),
                Tables\Columns\TextColumn::make('city')->toggleable(),
                Tables\Columns\TextColumn::make('status')->badge()->color(fn (OrderStatus $state) => $state->color())->formatStateUsing(fn (OrderStatus $state) => $state->label())->sortable(),
                Tables\Columns\TextColumn::make('total')->money('PKR')->sortable()->summarize(Tables\Columns\Summarizers\Sum::make()->money('PKR')),
                Tables\Columns\TextColumn::make('payment')->label('Payment')->badge()
                    ->state(fn (Order $record) => $record->paymentStatus())
                    ->formatStateUsing(fn ($state) => ['paid' => 'Paid', 'advance_paid' => 'Advance paid', 'partial' => 'Part paid', 'advance_pending' => 'Advance pending', 'cod' => 'COD'][$state] ?? $state)
                    ->color(fn ($state) => ['paid' => 'success', 'advance_paid' => 'info', 'partial' => 'warning', 'advance_pending' => 'danger', 'cod' => 'gray'][$state] ?? 'gray'),
                Tables\Columns\TextColumn::make('margin')->label('Margin')->state(fn (Order $record) => $record->marginPercent() !== null ? $record->marginPercent().'%' : '—')
                    ->visible(fn () => auth()->user()?->isOwner())->toggleable(),
                Tables\Columns\IconColumn::make('is_rush')->label('Rush')->boolean()->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('expected_ship_date')->label('Due')->date('j M')->sortable()->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options(OrderStatus::options())->multiple(),
                Tables\Filters\Filter::make('advance_pending')->label('Advance not verified')->query(fn (Builder $query) => $query->where('advance_required', '>', 0)->whereColumn('paid_total', '<', 'advance_required')->where('status', '!=', 'cancelled')),
                Tables\Filters\Filter::make('due_soon')->label('Due in next 3 days')->query(fn (Builder $query) => $query->whereNotIn('status', ['delivered', 'cancelled'])->whereBetween('expected_ship_date', [now()->toDateString(), now()->addDays(3)->toDateString()])),
                Tables\Filters\SelectFilter::make('city')->options(fn () => Order::distinct()->pluck('city', 'city')->all()),
                Tables\Filters\Filter::make('created')->form([Forms\Components\DatePicker::make('from'), Forms\Components\DatePicker::make('until')])
                    ->query(fn (Builder $query, array $data) => $query->when($data["from"] ?? null, fn ($query, $v) => $query->whereDate("created_at", ">=", $v))->when($data["until"] ?? null, fn ($query, $v) => $query->whereDate('created_at', '<=', $v))),
            ])
            ->actions([Tables\Actions\EditAction::make()->label('Open')])
            ->bulkActions([
                Tables\Actions\BulkAction::make('set_status')->label('Set status')->icon('heroicon-o-arrow-path')
                    ->form([Forms\Components\Select::make('status')->options(OrderStatus::options())->required()])
                    ->visible(fn () => ! auth()->user()?->hasRole('sales'))
                    ->action(fn ($records, array $data) => $records->each(fn (Order $o) => $o->setStatus(OrderStatus::from($data['status']), 'Bulk update', auth()->id())))
                    ->deselectRecordsAfterCompletion(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\ItemsRelationManager::class,
            RelationManagers\PaymentsRelationManager::class,
            RelationManagers\ArtworksRelationManager::class,
            RelationManagers\PurchaseOrdersRelationManager::class,
            RelationManagers\HistoryRelationManager::class,
            RelationManagers\NotificationsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'edit' => Pages\EditOrder::route('/{record}/edit'),
        ];
    }
}
