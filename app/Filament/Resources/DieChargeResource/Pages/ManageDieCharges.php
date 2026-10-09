<?php

namespace App\Filament\Resources\DieChargeResource\Pages;

use App\Filament\Resources\DieChargeResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageDieCharges extends ManageRecords
{
    protected static string $resource = DieChargeResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
