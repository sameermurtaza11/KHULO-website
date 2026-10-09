<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\RoleGated;
use App\Filament\Resources\QuoteResource\Pages;
use App\Models\Product;
use App\Models\Quote;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class QuoteResource extends Resource
{
    use RoleGated;

    protected static string $area = 'quotes';

    protected static ?string $model = Quote::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationGroup = 'Sales';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'reference';

    public static function getNavigationBadge(): ?string
    {
        $n = Quote::where('status', 'new')->count();

        return $n ?: null;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Request')->columns(3)->schema([
                Forms\Components\Select::make('status')->options(Quote::STATUSES)->required()->native(false),
                Forms\Components\TextInput::make('name'),
                Forms\Components\TextInput::make('phone')->tel(),
                Forms\Components\TextInput::make('email')->email(),
                Forms\Components\TextInput::make('city'),
                Forms\Components\Select::make('product_id')->label('Product')->options(fn () => Product::where('type', 'custom')->pluck('name', 'id'))->searchable(),
                Forms\Components\TextInput::make('product_label')->label('Requested items'),
                Forms\Components\TextInput::make('quantity')->numeric(),
                Forms\Components\DatePicker::make('deadline'),
                Forms\Components\TextInput::make('budget'),
                Forms\Components\Textarea::make('notes')->label('Customer notes')->columnSpanFull(),
                Forms\Components\Placeholder::make('file')->label('Customer file')->content(fn (?Quote $record) => $record?->artwork_path
                    ? new \Illuminate\Support\HtmlString('<a class="underline" target="_blank" href="'.e(\Illuminate\Support\Facades\URL::temporarySignedRoute('quote.file', now()->addMinutes(30), ['quote' => $record->id])).'">'.e($record->artwork_name).'</a>') : '—')->columnSpanFull(),
            ]),
            Forms\Components\Section::make('Your quote')->description('Add line items, then press “Send quote” on the page header — the customer gets a link + PDF and can accept it online.')->schema([
                Forms\Components\Repeater::make('quote_lines')->label('Line items')->columns(6)->defaultItems(0)->addActionLabel('Add line')->schema([
                    Forms\Components\TextInput::make('description')->required()->columnSpan(3),
                    Forms\Components\TextInput::make('qty')->numeric()->columnSpan(1),
                    Forms\Components\TextInput::make('total')->label('Amount (Rs)')->numeric()->required()->columnSpan(2)->live(onBlur: true),
                ])->live()->afterStateUpdated(fn ($state, Forms\Set $set) => $set('quoted_total', collect($state)->sum(fn ($l) => (float) ($l['total'] ?? 0)))),
                Forms\Components\Grid::make(3)->schema([
                    Forms\Components\TextInput::make('quoted_total')->label('Quoted total (Rs)')->numeric()->prefix('Rs')->helperText('Auto-sums the lines; override if needed.'),
                    Forms\Components\DatePicker::make('valid_until')->helperText('Default: '.setting('quote_validity_days', 7).' days from sending.'),
                    Forms\Components\Placeholder::make('link')->label('Customer link')->content(fn (?Quote $record) => $record ? $record->url() : '—'),
                ]),
                Forms\Components\Textarea::make('admin_notes')->label('Note shown to customer / internal')->rows(3),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('reference')->searchable()->weight('bold')->copyable(),
                Tables\Columns\TextColumn::make('created_at')->since()->sortable(),
                Tables\Columns\TextColumn::make('source')->badge()->color(fn ($state) => $state === 'rfq' ? 'primary' : 'gray'),
                Tables\Columns\TextColumn::make('name')->searchable()->placeholder('— (saved from calculator)')->description(fn (Quote $record) => $record->phone),
                Tables\Columns\TextColumn::make('product_label')->label('Items')->limit(30),
                Tables\Columns\TextColumn::make('quantity')->numeric(),
                Tables\Columns\TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => Quote::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => ['new' => 'danger', 'quoted' => 'warning', 'accepted' => 'success', 'lost' => 'gray', 'expired' => 'gray', 'draft' => 'gray'][$state] ?? 'gray'),
                Tables\Columns\TextColumn::make('total')->label('Amount')->state(fn (Quote $record) => $record->displayTotal())->money('PKR'),
                Tables\Columns\TextColumn::make('valid_until')->date('j M')->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options(Quote::STATUSES)->default(null)->multiple(),
                Tables\Filters\SelectFilter::make('source')->options(['rfq' => 'RFQ form', 'configurator' => 'Saved from calculator', 'admin' => 'Created by team']),
            ])
            ->actions([Tables\Actions\EditAction::make()->label('Open')]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListQuotes::route('/'),
            'create' => Pages\CreateQuote::route('/create'),
            'edit' => Pages\EditQuote::route('/{record}/edit'),
        ];
    }
}
