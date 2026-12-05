<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Used by local/Docker `php artisan schedule:work`. On Vercel, `vercel.json` schedules
// trigger `POST /cron/transactions-expire` protected by `CRON_SECRET`.
Schedule::command('transactions:expire')->daily();
