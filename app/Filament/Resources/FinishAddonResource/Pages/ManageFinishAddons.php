<?php

namespace App\Filament\Resources\FinishAddonResource\Pages;

use App\Filament\Resources\FinishAddonResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageFinishAddons extends ManageRecords
{
    protected static string $resource = FinishAddonResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
