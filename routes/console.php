<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Prottek ghonta e shob employee er workload abar check (deadline kache ashle flag update hoy)
Schedule::command('workload:check')->hourly();