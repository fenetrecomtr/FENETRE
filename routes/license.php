<?php

use App\Http\Controllers\Api\License\ActivateController;
use App\Http\Controllers\Api\License\CheckController;
use App\Http\Controllers\Api\License\MethodNotAllowedController;
use App\Http\Controllers\Api\License\ModuleRequestController;
use App\Http\Controllers\Api\License\UnknownEndpointController;
use App\Http\Controllers\Api\License\UpdateCheckController;
use App\Http\Controllers\Api\License\UpdateDownloadController;
use App\Http\Controllers\Api\License\UpdatePackageController;
use App\Services\Licensing\Http\ForceJsonApi;
use App\Services\Licensing\Http\LimitInvalidAttempts;
use App\Services\Licensing\Http\LimitLicenseCalls;
use App\Services\Licensing\Http\LogLicenseCall;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Lisans sunucusu API rotaları (önek: config('licensing.route_prefix'), grup: api)
|--------------------------------------------------------------------------
| ERP istemci sözleşmesi uçları. Oturumsuz ve CSRF'sizdir; cevaplar imzalıdır.
| Ara katman sırası: istek günlüğü -> genel oran sınırı -> biçim kapısı -> geçersiz-deneme freni -> uç sınırı.
| Güncelleme uçları: `update/check`, `update/download` (POST, imzalı cevap) ve imzalı bağlantıyla `update/package` (GET, ZIP).
*/

Route::middleware([LogLicenseCall::class, LimitLicenseCalls::class.':license-global', ForceJsonApi::class, LimitInvalidAttempts::class])
    ->name('license.')
    ->group(function (): void {
        Route::post('activate', ActivateController::class)->middleware(LimitLicenseCalls::class.':license-activate')->name('activate');
        Route::post('check', CheckController::class)->middleware(LimitLicenseCalls::class.':license-check')->name('check');
        Route::post('module/request', ModuleRequestController::class)->middleware(LimitLicenseCalls::class.':license-module')->name('module.request');
        Route::post('update/check', UpdateCheckController::class)->middleware(LimitLicenseCalls::class.':license-update')->name('update.check');
        Route::post('update/download', UpdateDownloadController::class)->middleware(LimitLicenseCalls::class.':license-update')->name('update.download');

        // Paket indirme: imza bağlantının kendisindedir; denetim denetleyicidedir (geçersiz bağlantı için biçimli JSON hata).
        Route::get('update/package/{release}/{license}', UpdatePackageController::class)
            ->where(['release' => '[0-9A-Za-z]{26}', 'license' => '[0-9A-Za-z]{26}'])
            ->name('update.package');

        // POST dışındaki yöntemler aynı yollarda ayrıntısız 405 alır.
        Route::any('{endpoint}', MethodNotAllowedController::class)->where('endpoint', 'activate|check|module/request|update/check|update/download');

        // Önekin altındaki (imzalı paket yolu hariç: o yol kendi 405'ini verir) diğer her yol sözleşme biçiminde 404 alır (site sayfasının HTML 404'ü ya da çerçevenin düz 405'i değil).
        Route::any('{unknown}', UnknownEndpointController::class)->where('unknown', '^(?!update/package/).*');
    });
