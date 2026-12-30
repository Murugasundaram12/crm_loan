<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Schedule::command('calls:analyze-quality --limit=50')
    ->everyFiveMinutes()
    ->withoutOverlapping();

Schedule::command('attendance:auto-checkout')
    ->dailyAt('19:00')
    ->withoutOverlapping();
