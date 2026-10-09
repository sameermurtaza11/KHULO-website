<?php

namespace App\Filament\Resources\DeliveryRateResource\Pages;

use App\Filament\Resources\DeliveryRateResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageDeliveryRates extends ManageRecords
{
    protected static string $resource = DeliveryRateResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
