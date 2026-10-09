<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PurgeTempUploads extends Command
{
    protected $signature = 'khulo:purge-temp-uploads';

    protected $description = 'Delete cart artwork uploads that were never turned into an order (older than 3 days).';

    public function handle(): int
    {
        $disk = Storage::disk('local');
        $n = 0;
        foreach ($disk->allFiles('artwork-tmp') as $f) {
            if ($disk->lastModified($f) < now()->subDays(3)->timestamp) {
                $disk->delete($f);
                $n++;
            }
        }
        $this->info("Deleted {$n} stale uploads");

        return self::SUCCESS;
    }
}
