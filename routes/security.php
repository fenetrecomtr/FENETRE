<?php

use App\Http\Controllers\Auth\UnlockAccountController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Hesap kilidi açma
|--------------------------------------------------------------------------
| Kilit e-postasındaki imzalı bağlantı: GET onay sayfasını gösterir, POST kilidi açar.
| İkisi de imza (`signed`) ve hız sınırı arkasındadır; imzasız veya süresi dolmuş istek 403 alır.
*/
Route::middleware(['signed', 'throttle:6,1'])->prefix('account/unlock')->group(function (): void {
    Route::get('{user}', [UnlockAccountController::class, 'show'])->name('security.unlock');
    Route::post('{user}', [UnlockAccountController::class, 'confirm'])->name('security.unlock.confirm');
});
