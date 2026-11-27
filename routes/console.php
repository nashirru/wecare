<?php

use App\Services\ViewCounterService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(fn () => app(ViewCounterService::class)->flush())
    ->name('views:flush')
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->onOneServer();
