<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('network:check-routers')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('subscribers:resume-suspended')->dailyAt('00:10')->withoutOverlapping();
Schedule::command('billing:run')->dailyAt('00:30')->withoutOverlapping();
Schedule::command('tickets:sla')->everyTenMinutes()->withoutOverlapping();

if (config('queue.default') === 'redis') {
    Schedule::command('horizon:snapshot')->everyFiveMinutes()->withoutOverlapping();
}

Schedule::command('backup:run')->dailyAt('02:00')->environments('production')->withoutOverlapping();
Schedule::command('backup:clean')->dailyAt('04:00')->environments('production')->withoutOverlapping();
Schedule::command('backup:monitor')->dailyAt('05:00')->environments('production')->withoutOverlapping();
