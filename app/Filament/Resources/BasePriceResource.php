<?php

namespace App\Filament\Resources;

use App\Filament\Actions\PriceTableActions;
use App\Filament\Concerns\RoleGated;
use App\Filament\Resources\BasePriceResource\Pages;
use App\Models\BasePrice;
use App\Models\Product;
use App\Models\ProductMaterial;
use App\Models\ProductSize;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BasePriceResource extends Resource
{
    use RoleGated;

    protected static string $area = 'prices';

    protected static ?string $model = BasePrice::class;

    protected static ?string $navigationIcon = 'heroicon-o-currency-rupee';

    protected static ?string $navigationGroup = 'Catalog & prices';

    protected static ?string $navigationLabel = 'Base prices';

    protected static ?string $modelLabel = 'base price';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('product_id')->relationship('product', 'name')->required()->live()->afterStateUpdated(fn (Forms\Set $set) => [$set('product_size_id', null), $set('product_material_id', null)]),
            Forms\Components\Select::make('product_size_id')->label('Size')->options(fn (Forms\Get $get) => ProductSize::where('product_id', $get('product_id'))->pluck('label', 'id'))->required(),
            Forms\Components\Select::make('product_material_id')->label('Material')->options(fn (Forms\Get $get) => ProductMaterial::where('product_id', $get('product_id'))->pluck('name', 'id'))->required(),
            Forms\Components\TextInput::make('qty_min')->label('Quantity tier (from qty)')->numeric()->required()->minValue(1),
            Forms\Components\TextInput::make('price')->label('Sell price / piece')->numeric()->prefix('Rs')->required(),
            Forms\Components\TextInput::make('cost')->label('Supplier cost / piece')->numeric()->prefix('Rs')->required()->helperText('Never shown to customers.'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('product_id')
            ->columns([
                Tables\Columns\TextColumn::make('product.name')->sortable()->searchable(),
                Tables\Columns\TextColumn::make('size.label')->label('Size')->searchable(),
                Tables\Columns\TextColumn::make('material.name')->label('Material'),
                Tables\Columns\TextColumn::make('qty_min')->label('Qty from')->numeric()->sortable(),
                Tables\Columns\TextInputColumn::make('price')->label('Sell price')->type('number')->step('0.5')->rules(['required', 'numeric', 'min:0'])->sortable(),
                Tables\Columns\TextInputColumn::make('cost')->label('Cost')->type('number')->step('0.5')->rules(['required', 'numeric', 'min:0']),
                Tables\Columns\TextColumn::make('margin')->label('Margin')->badge()
                    ->state(fn (BasePrice $record) => $record->marginPercent())->formatStateUsing(fn ($state) => $state === null ? '—' : $state.'%')
                    ->color(fn ($state) => PriceTableActions::marginColor($state !== null ? (float) $state : null))
                    ->tooltip(fn (BasePrice $record) => ($record->marginPercent() ?? 100) < \App\Services\Settings::float('margin_target', 20) ? 'Below your target margin of '.setting('margin_target').'%' : null),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('product_id')->label('Product')->relationship('product', 'name'),
                Tables\Filters\SelectFilter::make('qty_min')->label('Qty tier')->options(fn () => BasePrice::distinct()->orderBy('qty_min')->pluck('qty_min', 'qty_min')->all()),
                Tables\Filters\Filter::make('low_margin')->label('Below target margin')->query(fn (Builder $query) => $query->whereRaw('price > 0 and ((price - cost) / price * 100) < ?', [\App\Services\Settings::float('margin_target', 20)])),
            ])
            ->headerActions([
                PriceTableActions::bulkPercent(),
                Tables\Actions\Action::make('export')->label('Export CSV')->icon('heroicon-o-arrow-down-tray')->color('gray')
                    ->action(fn () => static::exportCsv()),
                Tables\Actions\Action::make('import')->label('Import CSV')->icon('heroicon-o-arrow-up-tray')->color('gray')
                    ->form([
                        Forms\Components\FileUpload::make('file')->label('CSV file')->storeFiles(false)->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel'])->required()
                            ->helperText('Columns: product_slug, size_label, material_name, qty_min, price, cost. Export first to get the exact format.'),
                    ])
                    ->action(fn (array $data) => static::importCsv($data['file'])),
            ])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()])
            ->bulkActions([Tables\Actions\BulkActionGroup::make([Tables\Actions\DeleteBulkAction::make()])])
            ->paginated([25, 50, 100]);
    }

    public static function exportCsv()
    {
        $name = 'khulo-base-prices-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['product_slug', 'size_label', 'material_name', 'qty_min', 'price', 'cost']);
            BasePrice::with(['product', 'size', 'material'])->orderBy('product_id')->orderBy('product_size_id')->orderBy('product_material_id')->orderBy('qty_min')->each(function (BasePrice $record) use ($out) {
                fputcsv($out, [$record->product->slug, $record->size->label, $record->material->name, $record->qty_min, $record->price, $record->cost]);
            });
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv']);
    }

    public static function importCsv($file): void
    {
        $handle = fopen($file->getRealPath(), 'r');
        $header = array_map(fn ($h) => strtolower(trim((string) $h, " \t\n\r\0\x0B\xEF\xBB\xBF")), fgetcsv($handle) ?: []);
        $need = ['product_slug', 'size_label', 'material_name', 'qty_min', 'price', 'cost'];
        if (array_diff($need, $header)) {
            \Filament\Notifications\Notification::make()->title('Wrong columns')->body('Expected: '.implode(', ', $need))->danger()->send();

            return;
        }
        $created = $updated = 0;
        $errors = [];
        $line = 1;
        while (($row = fgetcsv($handle)) !== false) {
            $line++;
            if (count(array_filter($row, fn ($v) => $v !== null && $v !== '')) === 0) {
                continue;
            }
            $record = array_combine($header, array_pad($row, count($header), null));
            $product = Product::where('slug', trim($record['product_slug']))->first();
            $size = $product?->sizes()->where('label', trim($record['size_label']))->first();
            $mat = $product?->materials()->where('name', trim($record['material_name']))->first();
            if (! $product || ! $size || ! $mat || ! is_numeric($record['qty_min']) || ! is_numeric($record['price']) || ! is_numeric($record['cost']) || $record['price'] < 0 || $record['cost'] < 0) {
                $errors[] = "line {$line}";

                continue;
            }
            $price = BasePrice::updateOrCreate(
                ['product_size_id' => $size->id, 'product_material_id' => $mat->id, 'qty_min' => (int) $record['qty_min']],
                ['product_id' => $product->id, 'price' => $record['price'], 'cost' => $record['cost']],
            );
            $price->wasRecentlyCreated ? $created++ : $updated++;
        }
        fclose($handle);
        Product::where('type', 'custom')->each(fn (Product $p) => $p->update(['from_price' => $p->basePrices()->min('price')]));

        $n = \Filament\Notifications\Notification::make()->title("Import done: {$created} added, {$updated} updated".($errors ? ', '.count($errors).' skipped' : ''));
        $errors ? $n->body('Check these rows: '.implode(', ', array_slice($errors, 0, 15)))->warning()->persistent() : $n->success();
        $n->send();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBasePrices::route('/'),
            'create' => Pages\CreateBasePrice::route('/create'),
            'edit' => Pages\EditBasePrice::route('/{record}/edit'),
        ];
    }
}
