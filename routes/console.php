<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Needs one cron line on the host: * * * * * php /path/to/artisan schedule:run
Schedule::command('portal:send-reminders')->dailyAt('07:30');
