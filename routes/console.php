<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Garrisol scheduled jobs
|--------------------------------------------------------------------------
| Run `php artisan schedule:work` (local) or cron:
|   * * * * * cd /path && php artisan schedule:run
*/
Schedule::command('garrisol:sweep-expired')->dailyAt('01:15');
Schedule::command('garrisol:mark-overdue-invoices')->dailyAt('01:30');
Schedule::command('garrisol:recalculate-grades')->dailyAt('02:00')->when(function () {
    $frequency = app(\App\Services\Settings::class)->customers()['grade_recalc'];
    if (now()->day !== 1) {
        return false;
    }

    return $frequency !== 'quarterly' || in_array((int) now()->month, [1, 4, 7, 10], true);
});
Schedule::call(fn () => app(\App\Services\Reports\ReportDelivery::class)->dispatchDue())->everyMinute();
Schedule::call(fn () => app(\App\Services\VisitReportService::class)->sweep())->everyFifteenMinutes();
