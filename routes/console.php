<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('checkout:reconcile')->everyFiveMinutes()->withoutOverlapping();

// Ayın son teslimatının 14 günlük iade süresi de dolmuş olur.
Schedule::command('payouts:generate')->monthlyOn(15, '03:00');
