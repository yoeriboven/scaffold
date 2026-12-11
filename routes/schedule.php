<?php

declare(strict_types=1);

// use Illuminate\Support\Facades\Schedule;
// use Spatie\Health\Commands\DispatchQueueCheckJobsCommand;
// use Spatie\ScheduleMonitor\Models\MonitoredScheduledTaskLogItem;

/**
 * Commented out until the packages below are installed: spatie/laravel-backup,
 * spatie/laravel-health, spatie/laravel-schedule-monitor, monicahq/laravel-cloudflare
 * and laravel/horizon.
 */

/** Daily: should be spread out */
// Schedule::command('backup:run')->dailyAt('07:00');
// Schedule::command('backup:clean')->dailyAt('07:05')->runInBackground();
// Schedule::command('model:prune', [
//     '--model' => [MonitoredScheduledTaskLogItem::class],
// ])->dailyAt('07:10');

// Schedule::command('cloudflare:reload')->dailyAt('09:00');

/** Others */
// Schedule::command(DispatchQueueCheckJobsCommand::class)->everyMinute();

// Schedule::command('horizon:snapshot')->everyFiveMinutes();
