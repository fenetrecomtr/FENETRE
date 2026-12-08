<?php

use App\Http\Controllers\Support\InboundEmailController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Destek: gelen-posta webhook ucu (POST /api/support/inbound/{kutu})
|--------------------------------------------------------------------------
| Oturumsuz ve CSRF'siz (`api` grubu); kimlik kanıtı sağlayıcıya göre imza/parola doğrulamasıdır
| (`InboundWebhookVerifier`). Kutu `public_id` ile bulunur; sıra numarası URL'ye girmez.
*/
Route::post('support/inbound/{mailbox:public_id}', InboundEmailController::class)
    ->middleware('throttle:support-inbound')
    ->name('support.inbound');
