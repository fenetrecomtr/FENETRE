<?php

use App\Http\Controllers\Hooks\Comms\MailHookController;
use App\Http\Controllers\Hooks\Comms\SmsHookController;
use Illuminate\Support\Facades\Route;

/*
| İletişim sağlayıcılarının teslimat geri bildirimleri (önek /hooks). İmza doğrulaması denetleyicide/sürücüde yapılır;
| yalnız POST kabul edilir. Yoklama sınırı denetleyicide, yalnız BAŞARISIZ doğrulamaları sayar (`HookAttemptLimiter`): imzası geçerli sağlayıcı
| trafiği asla sınırlanmaz; aynı IP kovasını paylaşan bir saldırgan meşru olayların 429 almasına yol açamaz.
*/
Route::prefix('comms')->group(function (): void {
    Route::post('mail/{provider}', MailHookController::class)->where('provider', '[a-z0-9_-]+')->name('hooks.comms.mail');
    Route::post('sms/{driver}', SmsHookController::class)->where('driver', '[a-z0-9_-]+')->name('hooks.comms.sms');
});
