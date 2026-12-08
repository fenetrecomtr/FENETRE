<?php

use App\Http\Controllers\Support\CsatController;
use App\Http\Controllers\Support\PortalFormController;
use App\Http\Controllers\Support\PortalPageController;
use App\Http\Controllers\Support\PortalSecurityHeaders;
use App\Http\Controllers\Support\ResolvePortalLocale;
use App\Http\Controllers\Support\TicketPortalController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Genel destek portalı (grup: web)
|--------------------------------------------------------------------------
| Yollar İngilizce ve dil-nötrdür; dil `?lang=` / oturum / tarayıcı tercihinden seçilir. Müşteri kimliği oturum
| değil, e-postadaki imzalı bağlantının jetonudur (veritabanında yalnız SHA-256 özeti). Tüm yanıtlar önbelleğe
| alınmaz ve dizinlenmez (`PortalSecurityHeaders`). Sayfalar sitenin ortak çizim hattından geçer (`PortalPageRenderer`).
*/
Route::middleware([ResolvePortalLocale::class, PortalSecurityHeaders::class])
    ->prefix('support')
    ->name('support.portal.')
    ->group(function (): void {
        Route::get('/', [PortalPageController::class, 'home'])->name('home');
        Route::get('received', [PortalPageController::class, 'received'])->name('received');

        Route::middleware('throttle:support-portal')->group(function (): void {
            Route::get('tickets', [TicketPortalController::class, 'index'])->name('tickets');
            Route::get('tickets/{ticketRef}', [TicketPortalController::class, 'show'])->name('ticket');
            Route::get('attachments/{media}', [TicketPortalController::class, 'attachment'])->name('attachment');

            // Livewire formlarının betiksiz POST yedekleri (CSRF korumalı).
            Route::post('tickets', [PortalFormController::class, 'ticket'])->name('tickets.store');
            Route::post('lookup', [PortalFormController::class, 'lookup'])->name('lookup.store');
            Route::post('tickets/{ticketRef}/reply', [TicketPortalController::class, 'reply'])->name('reply');
            Route::post('tickets/{ticketRef}/resolve', [TicketPortalController::class, 'resolve'])->name('resolve');
        });

        Route::middleware('throttle:support-csat')->group(function (): void {
            Route::get('csat/{token}', [CsatController::class, 'show'])->name('csat');
            Route::post('csat/{token}', [CsatController::class, 'store'])->name('csat.store');
        });
    });
