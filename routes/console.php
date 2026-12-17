<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Pemeriksaan berkala subscription yang melewati end_at.
Schedule::command('subscriptions:expire')
    ->everyFiveMinutes()
    ->withoutOverlapping();
