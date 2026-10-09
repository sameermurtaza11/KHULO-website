<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\RoleGated;
use App\Filament\Resources\ProductResource\Pages;
use App\Filament\Resources\ProductResource\RelationManagers;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class ProductResource extends Resource
{
    use RoleGated;

    protected static string $area = 'catalog';

    protected static ?string $model = Product::class;

    protected static ?string $navigationIcon = 'heroicon-o-cube';

    protected static ?string $navigationGroup = 'Catalog & prices';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Tabs::make()->columnSpanFull()->tabs([
                Forms\Components\Tabs\Tab::make('Details')->columns(2)->schema([
                    Forms\Components\TextInput::make('name')->required()->live(onBlur: true)->afterStateUpdated(fn ($state, Forms\Set $set, ?Product $record) => $record ? null : $set('slug', Str::slug($state))),
                    Forms\Components\TextInput::make('slug')->required()->unique(ignoreRecord: true)->helperText('This becomes the page URL: /your-slug'),
                    Forms\Components\Select::make('type')->options(['custom' => 'Configurable product', 'sample_kit' => 'Sample kit (fixed price in Settings)'])->default('custom')->required(),
                    Forms\Components\Select::make('illustration')->label('Placeholder illustration')->options(['mailer' => 'Mailer box', 'bag' => 'Courier bag', 'paper' => 'Paper bag', 'pizza' => 'Pizza / cake box', 'sticker' => 'Sticker / tape', 'card' => 'Card'])->default('mailer')->helperText('Shown until you upload real photos.'),
                    Forms\Components\TextInput::make('short_description')->columnSpanFull(),
                    Forms\Components\Textarea::make('description')->rows(4)->columnSpanFull(),
                    Forms\Components\FileUpload::make('image')->label('Main photo')->image()->disk('public')->directory('products')->imageResizeMode('contain')->imageResizeTargetWidth('1600')->maxSize(8192),
                    Forms\Components\FileUpload::make('gallery')->label('More photos')->multiple()->reorderable()->image()->disk('public')->directory('products')->maxFiles(8)->maxSize(8192),
                    Forms\Components\Toggle::make('is_active')->default(true),
                    Forms\Components\TextInput::make('sort')->numeric()->default(0),
                ]),
                Forms\Components\Tabs\Tab::make('Ordering rules')->columns(3)->schema([
                    Forms\Components\TextInput::make('moq')->label('Minimum order (pcs)')->numeric()->required()->default(50),
                    Forms\Components\TagsInput::make('qty_options')->label('Quantity chips')->placeholder('e.g. 100')->helperText('Shown as buttons in the calculator. Press Enter after each.')->columnSpan(2),
                    Forms\Components\Select::make('dimension_mode')->options(['lwh' => 'Length × Width × Height (boxes, bags)', 'lw' => 'Length × Width (flat items)'])->required()->default('lwh'),
                    Forms\Components\Toggle::make('allow_custom_size')->default(true),
                    Forms\Components\Toggle::make('allow_rush')->label('Offer rush production')->default(true),
                    Forms\Components\KeyValue::make('custom_limits')->label('Custom size limits (mm)')->keyLabel('Dimension (l / w / h)')->valueLabel('min,max')->helperText('Example: l = 120,450 — leave empty for no limits.')->columnSpanFull()
                        ->formatStateUsing(fn ($state) => collect($state ?? [])->map(fn ($v) => is_array($v) ? implode(',', $v) : $v)->all())
                        ->dehydrateStateUsing(fn ($state) => collect($state ?? [])->map(fn ($v) => array_map('intval', explode(',', (string) $v)))->all()),
                ]),
                Forms\Components\Tabs\Tab::make('Specs & content')->schema([
                    Forms\Components\Repeater::make('specs')->columns(3)->defaultItems(0)->schema([
                        Forms\Components\TextInput::make('label')->required(),
                        Forms\Components\TextInput::make('value')->required(),
                        Forms\Components\TextInput::make('tip')->label('Tooltip (explain jargon like GSM / ply)'),
                    ]),
                    Forms\Components\TagsInput::make('use_cases')->label('Great for…'),
                    Forms\Components\Textarea::make('artwork_guide')->rows(3),
                ]),
                Forms\Components\Tabs\Tab::make('SEO')->schema([
                    Forms\Components\TextInput::make('meta_title')->maxLength(70),
                    Forms\Components\Textarea::make('meta_description')->maxLength(170)->rows(2),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('sort')->reorderable('sort')->columns([
            Tables\Columns\ImageColumn::make('image')->disk('public')->square()->defaultImageUrl(asset('favicon.svg')),
            Tables\Columns\TextColumn::make('name')->searchable()->description(fn (Product $record) => '/'.$record->slug),
            Tables\Columns\TextColumn::make('moq')->label('MOQ'),
            Tables\Columns\TextColumn::make('from_price')->label('From / pc')->money('PKR'),
            Tables\Columns\TextColumn::make('sizes_count')->counts('sizes')->label('Sizes'),
            Tables\Columns\ToggleColumn::make('is_active')->label('Live'),
        ])->actions([
            Tables\Actions\EditAction::make(),
            Tables\Actions\Action::make('view')->label('View')->icon('heroicon-o-eye')->url(fn (Product $record) => $record->url(), true),
        ]);
    }

    public static function getRelations(): array
    {
        return [RelationManagers\SizesRelationManager::class, RelationManagers\MaterialsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}
