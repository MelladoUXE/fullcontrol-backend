<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Schedule: Process reminders every minute
Schedule::command('reminders:process')
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground()
    ->onSuccess(function () {
        info('Reminders processed successfully');
    })
    ->onFailure(function () {
        error_log('Failed to process reminders');
    });

// Schedule: Clean old audit logs (monthly, first day at 2am)
Schedule::command('audit:clean --days=365')
    ->monthlyOn(1, '02:00')
    ->withoutOverlapping()
    ->onSuccess(function () {
        info('Old audit logs cleaned successfully');
    });

// Schedule: Generate daily reports (optional - for future use)
// Schedule::command('reports:generate-daily')
//     ->dailyAt('23:00')
//     ->withoutOverlapping();

// Schedule: Send weekly summary (optional - for future use)
// Schedule::command('reports:weekly-summary')
//     ->weeklyOn(1, '08:00') // Lunes a las 8am
//     ->withoutOverlapping();
