<?php

namespace App\Filament\Resources\CustomerResource\Pages;

use App\Filament\Resources\CustomerResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditCustomer extends EditRecord
{
    protected static string $resource = CustomerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('wa')->label('WhatsApp')->icon('heroicon-o-chat-bubble-left-right')->color('gray')
                ->url(fn () => 'https://wa.me/92'.ltrim($this->record->phone, '0'), true),
            Actions\DeleteAction::make()->visible(fn () => auth()->user()?->isOwner()),
        ];
    }
}
