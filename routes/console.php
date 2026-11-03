<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Sinkronisasi status entitlement (active -> grace -> expired). Lazy recompute di
// EntitlementService tetap menutupi bila scheduler tidak berjalan.
Schedule::command('expiration:reconcile')->everyTenMinutes()->withoutOverlapping();
Schedule::command('staff:deactivate-ended')->everyTenMinutes()->withoutOverlapping();

// Transisi otomatis status event (upcoming/ongoing/completed) berdasarkan jadwal.
// Jalankan setiap menit agar transisi tidak tertunda lebih dari 1 menit dari jadwal aktual.
Schedule::command('events:sync-status')->everyMinute()->withoutOverlapping();
