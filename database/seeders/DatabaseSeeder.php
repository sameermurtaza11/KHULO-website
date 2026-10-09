<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([CatalogSeeder::class, MessageTemplateSeeder::class, ContentSeeder::class]);

        // First owner account. Change the password immediately after first login.
        User::firstOrCreate(['email' => env('ADMIN_EMAIL', 'admin@khulo.pk')], [
            'name' => 'KHULO Owner',
            'password' => env('ADMIN_PASSWORD', 'ChangeMe!12345'),
            'role' => 'owner',
        ]);

        if (app()->environment('local') && env('SEED_DEMO', true)) {
            $this->call(DemoSeeder::class);
        }
    }
}
