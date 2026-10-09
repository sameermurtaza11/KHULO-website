<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\RoleGated;
use App\Filament\Resources\DeliveryRateResource\Pages;
use App\Models\DeliveryRate;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class DeliveryRateResource extends Resource
{
    use RoleGated;

    protected static string $area = 'prices';

    protected static ?string $model = DeliveryRate::class;

    protected static ?string $navigationIcon = 'heroicon-o-truck';

    protected static ?string $navigationGroup = 'Catalog & prices';

    protected static ?string $navigationLabel = 'Delivery & city pages';

    protected static ?int $navigationSort = 7;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Delivery')->columns(3)->schema([
                Forms\Components\TextInput::make('city')->required()->live(onBlur: true)->afterStateUpdated(fn ($state, Forms\Set $set, ?DeliveryRate $record) => $record ? null : $set('slug', Str::slug($state))),
                Forms\Components\TextInput::make('slug')->required()->unique(ignoreRecord: true)->helperText('Used in URLs like /mailer-boxes-islamabad'),
                Forms\Components\TextInput::make('fee')->numeric()->prefix('Rs')->required(),
                Forms\Components\TextInput::make('free_over')->numeric()->prefix('Rs')->helperText('Free delivery when goods total reaches this.'),
                Forms\Components\TextInput::make('eta_min')->label('Days after dispatch (min)')->numeric()->required(),
                Forms\Components\TextInput::make('eta_max')->label('Days after dispatch (max)')->numeric()->required(),
                Forms\Components\Toggle::make('same_day')->label('Same-day local delivery'),
                Forms\Components\Toggle::make('is_active')->default(true),
                Forms\Components\TextInput::make('sort')->numeric()->default(0),
            ]),
            Forms\Components\Section::make('City landing pages (SEO)')->description('When enabled, pages like /mailer-boxes-lahore are generated for every product. Write unique local info — not copy-paste.')->schema([
                Forms\Components\Toggle::make('has_page')->label('Generate landing pages for this city'),
                Forms\Components\TextInput::make('headline')->columnSpanFull(),
                Forms\Components\Textarea::make('local_info')->label('Local delivery info (unique per city)')->rows(4)->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('sort')->reorderable('sort')->columns([
            Tables\Columns\TextColumn::make('city')->searchable(),
            Tables\Columns\TextInputColumn::make('fee')->type('number'),
            Tables\Columns\TextColumn::make('free_over')->money('PKR'),
            Tables\Columns\TextColumn::make('eta')->label('ETA')->state(fn (DeliveryRate $record) => $record->same_day ? 'Same day' : $record->eta_min.'–'.$record->eta_max.' days'),
            Tables\Columns\ToggleColumn::make('has_page')->label('City pages'),
            Tables\Columns\ToggleColumn::make('is_active')->label('Active'),
        ])->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageDeliveryRates::route('/')];
    }
}
