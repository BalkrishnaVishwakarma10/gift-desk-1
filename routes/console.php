<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', static function (): void {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Maintain max 2000 lines in laravel.log (FIFO deletion)
Schedule::command('logs:trim --lines=2000')->hourly();

// Retain only the last 10 days of activity logs
Schedule::command('activity-logs:clean --days=10')->daily();
Schedule::command('model:prune')->daily();
