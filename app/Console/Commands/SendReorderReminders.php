<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\NotificationService;
use Illuminate\Console\Command;

class SendReorderReminders extends Command
{
    protected $signature = 'khulo:reorder-reminders {--min=21 : days after delivery} {--max=35}';

    protected $description = 'Send the “reorder in one click” reminder 3–4 weeks after delivery (once per order).';

    public function handle(NotificationService $notify): int
    {
        $orders = Order::where('status', 'delivered')->whereNull('reorder_reminded_at')
            ->whereBetween('delivered_at', [now()->subDays((int) $this->option('max')), now()->subDays((int) $this->option('min'))])->get();
        $sent = 0;
        foreach ($orders as $o) {
            // Skip customers who already ordered again since this delivery.
            if ($o->customer_id && Order::where('customer_id', $o->customer_id)->where('created_at', '>', $o->delivered_at)->exists()) {
                $o->forceFill(['reorder_reminded_at' => now()])->saveQuietly();

                continue;
            }
            $notify->toCustomer('reorder_reminder', $o);
            $o->forceFill(['reorder_reminded_at' => now()])->saveQuietly();
            $sent++;
        }
        $this->info("Reorder reminders sent: {$sent}");

        return self::SUCCESS;
    }
}
