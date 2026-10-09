<?php

namespace App\Filament\Resources\PrintAddonResource\Pages;

use App\Filament\Resources\PrintAddonResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManagePrintAddons extends ManageRecords
{
    protected static string $resource = PrintAddonResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
