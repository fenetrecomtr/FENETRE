<?php

use App\Http\Controllers\Api\V1\CustomerController;
use App\Http\Controllers\Api\V1\LicenseController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\OpenApiController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\PingController;
use App\Http\Controllers\Api\V1\TicketController;
use App\Http\Controllers\Api\V1\UnknownPathController;
use App\Http\Middleware\ApiAuthenticate;
use App\Http\Middleware\ApiEtag;
use App\Http\Middleware\ApiIdempotency;
use App\Http\Middleware\ApiProblemResponses;
use App\Http\Middleware\ApiRateLimit;
use App\Http\Middleware\ApiRequestLogging;
use App\Http\Middleware\ApiRequireScope;
use App\Services\Api\ApiScope;
use App\Services\Api\OpenApiBuilder;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Genel API v1 (`/api/v1`, Sanctum kişisel erişim jetonu)
|--------------------------------------------------------------------------
| Yalnız Bearer jeton; çerez/oturum kipi yoktur. Her uç, jetonun kapsamı VE sahibinin güncel rol izni ile korunur.
| Sıra: hata biçimi -> günlük -> (kimlik doğrulama) -> hız sınırı -> ETag -> kapsam -> idempotency (yalnız yazma uçlarında).
| Her rota `#[ApiOperation]` ile belgelenmek zorundadır; belge `OpenApiBuilder` ile kodtan üretilir.
*/

Route::prefix('v1')
    ->name(OpenApiBuilder::ROUTE_NAME_PREFIX)
    ->middleware([ApiProblemResponses::class, ApiRequestLogging::class])
    ->group(function (): void {
        // Kimliksiz uçlar: IP başına hız sınırı.
        Route::middleware([ApiRateLimit::class, ApiEtag::class])->group(function (): void {
            Route::get('ping', PingController::class)->name('ping');
            Route::get('openapi.json', OpenApiController::class)->name('openapi');
        });

        // Kimlik doğrulamalı uçlar.
        Route::middleware([ApiAuthenticate::class, ApiRateLimit::class, ApiEtag::class])->group(function (): void {
            Route::get('me', MeController::class)->name('me');

            Route::middleware(ApiRequireScope::class.':'.ApiScope::CustomersRead->value)->group(function (): void {
                Route::get('customers', [CustomerController::class, 'index'])->name('customers.index');
                Route::get('customers/{publicId}', [CustomerController::class, 'show'])->whereAlphaNumeric('publicId')->name('customers.show');
            });

            Route::middleware(ApiRequireScope::class.':'.ApiScope::LicensesRead->value)->group(function (): void {
                Route::get('licenses', [LicenseController::class, 'index'])->name('licenses.index');
                Route::get('licenses/{publicId}', [LicenseController::class, 'show'])->whereAlphaNumeric('publicId')->name('licenses.show');
            });

            Route::middleware(ApiRequireScope::class.':'.ApiScope::PaymentsRead->value)->group(function (): void {
                Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
                Route::get('payments/{publicId}', [PaymentController::class, 'show'])->whereAlphaNumeric('publicId')->name('payments.show');
            });

            Route::middleware(ApiRequireScope::class.':'.ApiScope::TicketsRead->value)->group(function (): void {
                Route::get('tickets', [TicketController::class, 'index'])->name('tickets.index');
                Route::get('tickets/{publicId}', [TicketController::class, 'show'])->whereAlphaNumeric('publicId')->name('tickets.show');
                Route::get('tickets/{publicId}/messages', [TicketController::class, 'messages'])->whereAlphaNumeric('publicId')->name('tickets.messages');
            });

            Route::post('tickets/{publicId}/replies', [TicketController::class, 'reply'])
                // Kapsam, idempotency'den ÖNCE denetlenir: kapsamı sonradan daraltılan jeton eski yanıtı yeniden oynatamaz.
                ->middleware([ApiRequireScope::class.':'.ApiScope::TicketsReply->value, ApiIdempotency::class])
                ->whereAlphaNumeric('publicId')
                ->name('tickets.reply');
        });

        // Tanımsız v1 yolu (her yöntemle) aynı hata biçimini, hız sınırını ve günlüğü kullanır; tanımlı yolun yanlış yöntemi 405 olur.
        Route::fallback(UnknownPathController::class)->middleware(ApiRateLimit::class);
        Route::match(['POST', 'PUT', 'PATCH', 'DELETE'], '{unknownPath}', UnknownPathController::class)
            ->where('unknownPath', '.*')
            ->fallback()
            ->middleware(ApiRateLimit::class);
    });
