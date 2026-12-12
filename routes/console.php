<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Nightly encrypted backup. Runs inside `php artisan schedule:work` (a Windows service on the laptop).
Illuminate\Support\Facades\Schedule::command('shop:backup')->dailyAt('03:00')->withoutOverlapping();
