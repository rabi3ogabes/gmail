<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Keep account profiles + unread counts fresh.
Schedule::command('mail:sync')
    ->hourly()
    ->withoutOverlapping();

// Proactively surface tokens that need re-auth.
Schedule::command('accounts:verify-tokens')
    ->dailyAt('06:00')
    ->withoutOverlapping();
