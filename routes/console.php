<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Expire promoted listings, sponsored posts and banners once their paid run ends.
Schedule::command('advertise:expire')->everyFifteenMinutes();
