<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('khulo:reorder-reminders')->dailyAt('10:00')->withoutOverlapping();
Schedule::command('khulo:expire-quotes')->dailyAt('00:30');
Schedule::command('khulo:purge-temp-uploads')->dailyAt('03:00');

// Off-server backups (configure disks in config/backup.php + .env). Cleans old ones, then dumps DB + files.
Schedule::command('backup:clean')->dailyAt('01:00');
Schedule::command('backup:run')->dailyAt('01:30');
Schedule::command('backup:monitor')->dailyAt('05:00');
