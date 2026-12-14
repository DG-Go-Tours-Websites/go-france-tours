<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Trash is kept for 60 days (needs the server cron that runs "php artisan schedule:run" every minute)
\Illuminate\Support\Facades\Schedule::command('trash:purge')->daily()->withoutOverlapping();
