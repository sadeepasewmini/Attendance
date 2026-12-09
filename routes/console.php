<?php

use App\Models\Setting;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

$tz = config('app.timezone', 'Asia/Colombo');
$scheduledTime = '08:00';
try {
    $candidate = (string) Setting::get('monthly_report_email_time', '08:00');
    if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $candidate)) {
        $scheduledTime = $candidate;
    }
} catch (Throwable) {
    $scheduledTime = '08:00';
}

Schedule::command('report:send-monthly')
    ->dailyAt($scheduledTime)
    ->timezone($tz)
    ->withoutOverlapping();

Schedule::command('finance:auto-lock-periods')
    ->dailyAt('00:15')
    ->timezone($tz)
    ->withoutOverlapping();
