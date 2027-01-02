<?php

use App\Services\Billing;
use App\Services\Meta\ConversionsApi;
use App\Services\Sms\SmsDispatcher;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('billing:run', function (Billing $billing) {
    $s = $billing->runDaily();
    $this->info("Invoices: {$s['invoices']}, reminders: {$s['reminders']}, suspended: {$s['suspended']}");
})->purpose('Generate renewal invoices, send reminders, suspend overdue services');

Schedule::command('billing:run')->dailyAt('09:00')->timezone('Asia/Dhaka');

Artisan::command('sms:send', function (SmsDispatcher $dispatcher) {
    // Once SMS has its own site, campaigns are sent from there and only there.
    if (config('app.sms_url')) {
        return;
    }
    $this->info('SMS handled: '.$dispatcher->run());
})->purpose('Send queued and scheduled bulk SMS');

Schedule::command('sms:send')->everyMinute()->withoutOverlapping(5);

Artisan::command('meta:send', function (ConversionsApi $api) {
    $this->info('Meta events sent: '.$api->run());
})->purpose('Send stored events to the Meta Conversions API');

Schedule::command('meta:send')->everyMinute()->withoutOverlapping(5);
