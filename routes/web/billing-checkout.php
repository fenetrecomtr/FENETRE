<?php

use App\Http\Controllers\Billing\CheckoutController;
use App\Http\Controllers\Billing\CheckoutReturnController;
use App\Http\Controllers\Billing\PaymentLinkController;
use App\Http\Middleware\Billing\ApplyBillingLocale;
use App\Http\Middleware\Billing\NoIndex;
use App\Http\Middleware\Billing\RequireCheckoutLink;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Ödeme sayfaları (checkout, sağlayıcı dönüşü, tahsilat bağlantısı)
|--------------------------------------------------------------------------
| Oturum çerezli `web` grubu; tüm yanıtlar arama dizininin dışındadır (`NoIndex`). Sipariş adresleri imzalıdır
| (`RequireCheckoutLink`) ve ULID `public_id` kullanır; sıralı kimlik hiçbir adreste yoktur.
| Yollar dil-nötrdür (öneksiz): dil, ödeme formunda `lang` parametresinden ve oturumdan, sipariş sayfalarında siparişin dilinden
| gelir (`ApplyBillingLocale`, hız sınırı ve doğrulamadan önce). Müşteri portalı: `customer-area.php`.
*/
Route::middleware([NoIndex::class, ApplyBillingLocale::class])->group(function (): void {
    // Ödeme formu: özet/vergi önizlemesi ve siparişi tamamlama. `summary` betik varken özet bloğunu sunucuda yeniden hesaplar.
    // Önizleme dış vergi doğrulaması (VIES) çağırabildiği için GET de hız sınırlıdır.
    Route::get('/checkout', [CheckoutController::class, 'show'])->middleware('throttle:60,1')->name('billing.checkout');
    Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:30,1')->name('billing.checkout.store');
    Route::post('/checkout/summary', [CheckoutController::class, 'summary'])->middleware('throttle:60,1')->name('billing.checkout.summary');

    // Sağlayıcıdan dönüş, vazgeçme ve tahsilat bağlantısı: imzalı + (dönüşte) siparişe özel belirteç.
    Route::middleware([RequireCheckoutLink::class, 'throttle:60,1'])->whereUlid('order')->group(function (): void {
        Route::get('/checkout/return/{order}', [CheckoutReturnController::class, 'show'])->name('billing.checkout.return');
        Route::get('/checkout/cancelled/{order}', [CheckoutReturnController::class, 'cancelled'])->name('billing.checkout.cancelled');
        Route::get('/pay/{order}', [PaymentLinkController::class, 'show'])->name('billing.pay');
        Route::post('/pay/{order}/start', [PaymentLinkController::class, 'start'])->name('billing.pay.start');
    });
});
