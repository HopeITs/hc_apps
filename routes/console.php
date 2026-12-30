<?php

use Illuminate\Support\Facades\Schedule;

// Needs one cron line on the server: * * * * * php artisan schedule:run
Schedule::command('registry:deliver')->everyFiveMinutes()->withoutOverlapping()->when(fn () => config('hope.push'));
Schedule::command('registry:sync')->hourly()->withoutOverlapping()->when(fn () => config('hope.data_notice') !== 'synthetic');
Schedule::command('metrics:refresh')->dailyAt('05:30')->when(fn () => config('hope.data_notice') !== 'synthetic');
