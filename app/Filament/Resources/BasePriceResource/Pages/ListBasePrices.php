<?php

namespace App\Filament\Resources\BasePriceResource\Pages;

use App\Filament\Resources\BasePriceResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListBasePrices extends ListRecords
{
    protected static string $resource = BasePriceResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }

}
