<?php

use App\Http\Controllers\Billing\InvoiceDownloadController;
use App\Http\Controllers\Billing\LegacyAreaRedirectController;
use App\Http\Controllers\Billing\PortalController;
use App\Http\Controllers\Billing\PortalProfileController;
use App\Http\Controllers\Billing\PortalSubscriptionController;
use App\Http\Controllers\Billing\PortalSupportController;
use App\Http\Middleware\AuthenticateCustomer;
use App\Http\Middleware\Billing\NoIndex;
use App\Services\Accounts\CustomerAreaUrls;
use App\Site\Routing\SiteUrlPolicy;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Müşteri alanı (`/hesabim/`, `/en/account/`, `/de/konto/`...)
|--------------------------------------------------------------------------
| Doğrulanmış müşteri oturumu ister (`AuthenticateCustomer`, `customer` koruyucusu; yönetim oturumundan ayrıdır). Adreste
| müşteri kimliği yoktur: her sorgu oturumdaki kayda kapsanır, başka müşterinin kaydı 404 verir. Yanıtlar dizine ve ara
| belleğe girmez (`NoIndex`). Adresler dile özeldir (`config/accounts.php` `slugs.area` ve `area_pages`): ana dil öneksiz,
| diğerleri önekli; rota adı `area.{sayfa}.{dil}`. Alanın dili hesabın dilidir: başka dilin adresi hesabın dilindeki
| karşılığına yönlendirilir. Giriş, kayıt ve parola ekranları: `accounts.php`; ödeme sayfaları: `billing-checkout.php`.
*/
$urls = app(CustomerAreaUrls::class);

foreach (app(SiteUrlPolicy::class)->locales() as $locale) {
    $at = fn (string $page, array $params = []): string => trim($urls->path($page, $locale, $params), '/');

    Route::middleware([NoIndex::class, AuthenticateCustomer::class, 'throttle:120,1,billing'])->group(function () use ($at, $locale): void {
        Route::get($at('home'), [PortalController::class, 'home'])->name("area.home.{$locale}");
        Route::get($at('licenses'), [PortalController::class, 'licenses'])->name("area.licenses.{$locale}");
        Route::get($at('subscription'), [PortalSubscriptionController::class, 'show'])->name("area.subscription.{$locale}");
        Route::get($at('invoices'), [PortalController::class, 'invoices'])->name("area.invoices.{$locale}");
        Route::get($at('invoice', ['invoice' => '{invoice}']), [PortalController::class, 'invoice'])->whereUlid('invoice')->name("area.invoice.{$locale}");
        Route::get($at('history'), [PortalController::class, 'history'])->name("area.history.{$locale}");
        Route::get($at('profile'), [PortalProfileController::class, 'show'])->name("area.profile.{$locale}");

        Route::get($at('support'), [PortalSupportController::class, 'index'])->name("area.support.{$locale}");
        Route::get($at('support-new'), [PortalSupportController::class, 'create'])->name("area.support-new.{$locale}");
        Route::post($at('support-new'), [PortalSupportController::class, 'store'])->name("area.support-new.store.{$locale}");
        Route::get($at('support-ticket', ['ticket' => '{ticket}']), [PortalSupportController::class, 'show'])->whereUlid('ticket')->name("area.support-ticket.{$locale}");
        Route::post($at('support-reply', ['ticket' => '{ticket}']), [PortalSupportController::class, 'reply'])->whereUlid('ticket')->name("area.support-reply.{$locale}");
        Route::post($at('support-resolve', ['ticket' => '{ticket}']), [PortalSupportController::class, 'resolve'])->whereUlid('ticket')->name("area.support-resolve.{$locale}");
        Route::get($at('support-file', ['ticket' => '{ticket}', 'media' => '{media}']), [PortalSupportController::class, 'attachment'])->whereUlid('ticket')->whereUuid('media')->name("area.support-file.{$locale}");

        Route::post($at('plan'), [PortalSubscriptionController::class, 'changePlan'])->name("area.plan.{$locale}");
        Route::post($at('cancel'), [PortalSubscriptionController::class, 'cancel'])->name("area.cancel.{$locale}");
        Route::post($at('resume'), [PortalSubscriptionController::class, 'resume'])->name("area.resume.{$locale}");
        Route::post($at('payment-method'), [PortalSubscriptionController::class, 'paymentMethod'])->name("area.payment-method.{$locale}");
        Route::get($at('return'), [PortalSubscriptionController::class, 'paymentMethodReturn'])->name("area.return.{$locale}");
        Route::post($at('profile'), [PortalProfileController::class, 'update'])->name("area.profile.update.{$locale}");
    });

    // Oturumsuz tek belge indirme: ödemeyi başlatan tarayıcıya verilen kısa ömürlü imzalı adres.
    Route::get($at('download', ['invoice' => '{invoice}']), InvoiceDownloadController::class)
        ->middleware([NoIndex::class, 'signed', 'throttle:20,1,invoice-download'])
        ->whereUlid('invoice')
        ->name("area.download.{$locale}");
}

// Eski `/billing/...` adresleri: hesabın (yoksa tarayıcının) dilindeki yeni adrese geçici yönlendirilir.
Route::get('/billing/{path?}', LegacyAreaRedirectController::class)->where('path', '.*')->middleware(NoIndex::class)->name('area.legacy');
