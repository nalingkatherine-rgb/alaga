<?php

use App\Services\AlertService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Scheduled alert check (Appendix M, "Check Alerts"): alerts are computed from stock records
// and shown on the Alerts page and dashboard; this command reports the current counts.
Artisan::command('alaga:check-alerts', function (AlertService $alerts) {
    $this->info('Low-stock alerts: ' . $alerts->lowStock(null)->count());
    $this->info('Approaching-expiry / expired batches: ' . $alerts->nearExpiry(null)->count());
})->purpose('Check low-stock and approaching-expiry alert rules');

Schedule::command('alaga:check-alerts')->hourly();
