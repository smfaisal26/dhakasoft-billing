<?php

use App\Services\Billing;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('billing:run', function (Billing $billing) {
    $s = $billing->runDaily();
    $this->info("Invoices: {$s['invoices']}, reminders: {$s['reminders']}, suspended: {$s['suspended']}");
})->purpose('Generate renewal invoices, send reminders, suspend overdue services');

Schedule::command('billing:run')->dailyAt('09:00')->timezone('Asia/Dhaka');
