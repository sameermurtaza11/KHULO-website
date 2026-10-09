<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class Install extends Command
{
    protected $signature = 'khulo:install {--email=} {--name=Owner} {--password=} {--demo : also load demo orders/quotes}';

    protected $description = 'First-time setup: migrate, seed catalog/content/templates, create the owner login.';

    public function handle(): int
    {
        $this->call('migrate', ['--force' => true]);
        $this->call('db:seed', ['--class' => 'Database\\Seeders\\CatalogSeeder', '--force' => true]);
        $this->call('db:seed', ['--class' => 'Database\\Seeders\\MessageTemplateSeeder', '--force' => true]);
        $this->call('db:seed', ['--class' => 'Database\\Seeders\\ContentSeeder', '--force' => true]);
        if ($this->option('demo')) {
            $this->call('db:seed', ['--class' => 'Database\\Seeders\\DemoSeeder', '--force' => true]);
        }
        $this->call('storage:link');

        $email = $this->option('email') ?: $this->ask('Owner email');
        $password = $this->option('password') ?: $this->secret('Owner password (min 10 chars)');
        if (strlen((string) $password) < 10) {
            $this->error('Password must be at least 10 characters.');

            return self::FAILURE;
        }
        User::updateOrCreate(['email' => $email], ['name' => $this->option('name'), 'password' => $password, 'role' => 'owner', 'is_active' => true]);
        $this->info("Owner {$email} ready. You will set up two-factor on first sign-in at /admin.");

        return self::SUCCESS;
    }
}
