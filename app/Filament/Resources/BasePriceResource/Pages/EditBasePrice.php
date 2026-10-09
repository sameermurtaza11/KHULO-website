<?php

namespace App\Filament\Resources\BasePriceResource\Pages;

use App\Filament\Resources\BasePriceResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditBasePrice extends EditRecord
{
    protected static string $resource = BasePriceResource::class;


    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
