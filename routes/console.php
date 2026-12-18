<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('network:check-routers')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('subscribers:resume-suspended')->dailyAt('00:10')->withoutOverlapping();
