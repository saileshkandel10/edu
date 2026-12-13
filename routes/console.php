<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Batch 7 — hourly live-class reminders (classes starting within 24h).
// Needs a real scheduler in production: `php artisan schedule:run`
// every minute via cron (cPanel) — Vercel has no scheduler, so there
// reminders only go out when the command is run manually.
use Illuminate\Support\Facades\Schedule;

Schedule::command('classes:send-reminders')->hourly();
