<?php

use Illuminate\Support\Facades\Schedule;

/*
| Add ONE cron entry on the server (cPanel → Cron Jobs), every minute:
|   * * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
*/

// Automatic fee-due reminders (only if switched on in Notification Settings)
Schedule::command('fees:send-reminders')->dailyAt('10:00')->withoutOverlapping();

// Process queued SMS / WhatsApp messages (works on shared hosting without a daemon)
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=1')->everyMinute()->withoutOverlapping();

// Daily safety copy of the database at night (uploads every Sunday); kept 15 days
Schedule::command('backup:run')->dailyAt('02:30')->withoutOverlapping();

// Heartbeat: Owner panel → Health shows whether the cron job is running
Schedule::call(fn () => \Illuminate\Support\Facades\Cache::forever('scheduler:last_run', now()->toIso8601String()))->everyMinute()->name('heartbeat');

// Package renewal emails to schools 7, 3 and 1 day(s) before the end
Schedule::command('schools:remind-renewals')->dailyAt('09:40')->withoutOverlapping();
