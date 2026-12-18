<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('network:check-routers')->everyFiveMinutes()->withoutOverlapping();
