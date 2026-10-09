<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Filament\Actions\NotifyAction;
use App\Filament\Resources\OrderResource;
use App\Models\Order;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            NotifyAction::make(),
            Actions\Action::make('invoice')->label('Invoice PDF')->icon('heroicon-o-document-arrow-down')->color('gray')
                ->url(fn (Order $record) => $record->invoiceUrl(), true),
            Actions\ActionGroup::make([
                Actions\Action::make('track')->label('Customer tracking page')->icon('heroicon-o-eye')->url(fn (Order $record) => $record->trackUrl(), true),
                Actions\Action::make('proofpage')->label('Customer proof page')->icon('heroicon-o-photo')->url(fn (Order $record) => $record->proofUrl(), true),
                Actions\Action::make('paypage')->label('Customer payment page')->icon('heroicon-o-banknotes')->url(fn (Order $record) => $record->paymentUrl(), true),
            ])->label('Customer links')->icon('heroicon-o-link')->button()->color('gray'),
            Actions\DeleteAction::make()->visible(fn () => auth()->user()?->isOwner()),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Record who changed the status (history is written by the model).
        if (($data['status'] ?? null) !== $this->record->status->value) {
            $this->record->statusNote = 'Updated in admin';
        }

        return $data;
    }
}
