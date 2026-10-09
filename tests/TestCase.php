<?php

namespace Tests;

use Database\Seeders\CatalogSeeder;
use Database\Seeders\ContentSeeder;
use Database\Seeders\MessageTemplateSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function seedShop(): void
    {
        $this->seed([CatalogSeeder::class, MessageTemplateSeeder::class, ContentSeeder::class]);
        \App\Services\Settings::flush();
    }

    protected function csrfHeaders(): array
    {
        return [];
    }
}
