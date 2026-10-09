<?php

namespace App\Filament\Actions;

use App\Models\Product;
use App\Services\Settings;
use Filament\Forms;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;

/** Shared “bulk % change” (paper rate hike) action for the price tables. */
class PriceTableActions
{
    /**
     * @param  array<string,string>  $priceColumns  column => label, e.g. ['price' => 'Sell price', 'cost' => 'Cost price']
     */
    public static function bulkPercent(array $priceColumns = ['price' => 'Sell price', 'cost' => 'Cost price']): \Filament\Tables\Actions\Action
    {
        return \Filament\Tables\Actions\Action::make('bulk_percent')
            ->label('Bulk % change')
            ->icon('heroicon-o-arrow-trending-up')
            ->color('warning')
            ->form([
                Forms\Components\TextInput::make('percent')->numeric()->required()->suffix('%')->helperText('Positive to increase (e.g. 8 for a paper-rate hike), negative to decrease.')->minValue(-90)->maxValue(200),
                Forms\Components\CheckboxList::make('columns')->options($priceColumns)->default(array_keys($priceColumns))->required(),
                Forms\Components\Select::make('product_id')->label('Only this product (optional)')->options(fn () => Product::where('type', 'custom')->pluck('name', 'id'))->placeholder('All products'),
            ])
            ->modalDescription('Applies to every row in this table (or the chosen product). Use the audit log to see what changed.')
            ->requiresConfirmation()
            ->action(function (array $data, \Filament\Tables\Contracts\HasTable $livewire) {
                /** @var Builder $query */
                $query = $livewire->getResource()::getEloquentQuery();
                if (! empty($data['product_id'])) {
                    $query->where('product_id', $data['product_id']);
                }
                $factor = 1 + ((float) $data['percent'] / 100);
                $n = 0;
                $query->each(function ($row) use ($data, $factor, &$n) {
                    foreach ($data['columns'] as $col) {
                        $row->{$col} = round($row->{$col} * $factor, 2);
                    }
                    $row->save();
                    $n++;
                });
                Product::where('type', 'custom')->each(fn (Product $p) => $p->update(['from_price' => $p->basePrices()->min('price')]));
                Notification::make()->title("Updated {$n} rows by {$data['percent']}%")->success()->send();
            });
    }

    /** Refuse silent under-pricing: returns the margin % of price vs cost or null. */
    public static function margin(float $price, float $cost): ?float
    {
        return $price > 0 ? round(($price - $cost) / $price * 100, 1) : null;
    }

    public static function marginColor(?float $m): string
    {
        return $m === null ? 'gray' : ($m < Settings::float('margin_target', 20) ? 'danger' : 'success');
    }
}
