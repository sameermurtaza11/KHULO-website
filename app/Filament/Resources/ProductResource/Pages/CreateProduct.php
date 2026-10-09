<?php

namespace App\Filament\Resources\ProductResource\Pages;

use App\Filament\Resources\ProductResource;
use App\Support\Img;
use Filament\Resources\Pages\CreateRecord;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return self::webp($data);
    }

    /** Convert uploads to WebP for faster LCP. */
    public static function webp(array $data): array
    {
        if (! empty($data['image'])) {
            $data['image'] = Img::toWebp($data['image']);
        }
        if (! empty($data['gallery'])) {
            $data['gallery'] = array_map(fn ($p) => Img::toWebp($p), $data['gallery']);
        }

        return $data;
    }
}
