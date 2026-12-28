<?php

declare(strict_types=1);

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('lamps:check-offline')->everyMinute();
Schedule::command('energy:recap --period=daily')->dailyAt('23:55');
Schedule::command('energy:recap --period=monthly')->monthlyOn(1, '00:10');
