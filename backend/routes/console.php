<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Every job is safe to repeat, and runs often instead of once a night: the server can be a laptop
// that sleeps at night, and a job that only runs at 2 AM would then never run at all.
Schedule::command('loans:process-due')->hourly();
Schedule::command('events:remind')->hourly();
Schedule::command('badges:award')->hourly();
Schedule::command('accounts:prune-unverified')->hourly();
Schedule::command('trust:recalculate')->everySixHours();
