<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\RoleGated;
use App\Filament\Resources\CustomerResource\Pages;
use App\Filament\Resources\CustomerResource\RelationManagers;
use App\Models\Customer;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CustomerResource extends Resource
{
    use RoleGated;

    protected static string $area = 'customers';

    protected static ?string $model = Customer::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationGroup = 'Sales';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->required(),
            Forms\Components\TextInput::make('phone')->tel()->required()->unique(ignoreRecord: true)->dehydrateStateUsing(fn ($state) => Customer::normalizePhone($state)),
            Forms\Components\TextInput::make('email')->email(),
            Forms\Components\TextInput::make('city'),
            Forms\Components\Select::make('tags')->multiple()->options(Customer::TAGS),
            Forms\Components\Select::make('credit_status')->options(['none' => 'No credit (default)', 'approved' => 'Credit approved', 'blocked' => 'Blocked'])->default('none'),
            Forms\Components\TextInput::make('referral_code')->disabled(),
            Forms\Components\Textarea::make('notes')->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->modifyQueryUsing(fn (Builder $query) => $query->withCount(['orders as orders_count' => fn ($query) => $query->where('status', '!=', 'cancelled')])->withSum(['orders as lifetime' => fn ($query) => $query->where('status', '!=', 'cancelled')], 'total'))
            ->columns([
                Tables\Columns\TextColumn::make('name')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('phone')->searchable()->copyable(),
                Tables\Columns\TextColumn::make('city'),
                Tables\Columns\TextColumn::make('tags')->badge()->formatStateUsing(fn ($state) => Customer::TAGS[$state] ?? $state),
                Tables\Columns\TextColumn::make('orders_count')->label('Orders')->sortable(),
                Tables\Columns\IconColumn::make('repeat')->label('Repeat')->boolean()->state(fn ($record) => ($record->orders_count ?? 0) > 1),
                Tables\Columns\TextColumn::make('lifetime')->label('Lifetime value')->money('PKR')->sortable()->visible(fn () => auth()->user()?->isOwner()),
                Tables\Columns\TextColumn::make('credit_status')->badge()->color(fn ($state) => ['approved' => 'success', 'blocked' => 'danger'][$state] ?? 'gray')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\Filter::make('repeat')->label('Repeat customers')->query(fn (Builder $query) => $query->has('orders', '>', 1)),
                Tables\Filters\SelectFilter::make('tag')->label('Tag')->options(Customer::TAGS)->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null, fn ($query, $v) => $query->whereJsonContains('tags', $v))),
            ])
            ->actions([Tables\Actions\EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [RelationManagers\OrdersRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCustomers::route('/'),
            'create' => Pages\CreateCustomer::route('/create'),
            'edit' => Pages\EditCustomer::route('/{record}/edit'),
        ];
    }
}
