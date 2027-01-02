<?php

use App\Http\Controllers\Api\NoticeController;
use App\Http\Controllers\Api\SmsController;
use App\Http\Middleware\SmsApiKey;
use App\Http\Middleware\SmsApiMoved;
use Illuminate\Support\Facades\Route;

Route::middleware([SmsApiMoved::class, SmsApiKey::class, 'throttle:300,1'])->prefix('v1/sms')->name('api.sms.')->group(function () {
    Route::post('/send', [SmsController::class, 'send'])->name('send');
    Route::match(['get', 'post'], '/balance', [SmsController::class, 'balance'])->name('balance');
    Route::match(['get', 'post'], '/report/{campaign}', [SmsController::class, 'report'])->name('report')->whereNumber('campaign');
});

Route::post('/v1/notice', NoticeController::class)->name('api.notice')->middleware('throttle:60,1');
