<?php

namespace App\Filament\Resources\ProductResource\Pages;

use App\Filament\Resources\ProductResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('recalc')->label('Recalculate “from” price')->icon('heroicon-o-calculator')->color('gray')
                ->action(function () {
                    $this->record->update(['from_price' => $this->record->basePrices()->min('price')]);
                    \Filament\Notifications\Notification::make()->title('Updated')->success()->send();
                }),
            Actions\Action::make('view')->label('View on site')->icon('heroicon-o-eye')->color('gray')->url(fn () => $this->record->url(), true),
            Actions\DeleteAction::make()->visible(fn () => auth()->user()?->isOwner()),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return CreateProduct::webp($data);
    }
}
