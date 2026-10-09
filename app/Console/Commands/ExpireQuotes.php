<?php

namespace App\Console\Commands;

use App\Models\Quote;
use Illuminate\Console\Command;

class ExpireQuotes extends Command
{
    protected $signature = 'khulo:expire-quotes';

    protected $description = 'Mark quotes past their validity date as expired (paper rates change).';

    public function handle(): int
    {
        $n = Quote::whereIn('status', ['draft', 'quoted'])->whereDate('valid_until', '<', today())->update(['status' => 'expired']);
        $this->info("Quotes expired: {$n}");

        return self::SUCCESS;
    }
}
