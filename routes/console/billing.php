<?php

use App\Services\Billing\ExchangeRates\ExchangeRateService;
use App\Services\Billing\Orders\OrderService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

/*
| Zamanlanmış görevler: faturalama veri çekirdeği.
| Abonelik yenileme, dunning ve ödeme uzlaştırma görevleri ilgili servisleri yazan görevler tarafından eklenir.
*/

// Süresi dolan bekleyen/başarısız siparişleri kapatır ve kupon kullanım haklarını geri verir.
Schedule::call(fn () => app(OrderService::class)->expireDue())
    ->name('billing:expire-orders')
    ->everyTenMinutes()
    ->onOneServer()
    ->withoutOverlapping();

// Günlük kurları (yalnız raporlama) kaynağın yayın saatinden sonra alır; kaynak erişilemezse son kur kullanılmaya devam eder.
Schedule::call(function (): void {
    try {
        app(ExchangeRateService::class)->sync();
    } catch (Throwable $exception) {
        Log::warning('Kur senkronizasyonu başarısız; son kayıtlı kur kullanılacak.', ['error' => $exception->getMessage()]);
    }
})
    ->name('billing:sync-exchange-rates')
    ->dailyAt('16:30')
    ->onOneServer()
    ->withoutOverlapping();

// Yenileme: dönem sonu gelen abonelikler faturalanır/tahsil edilir, iptal edilenler ve biten denemeler sonlanır.
Schedule::command('billing:renew-subscriptions')->hourly()->onOneServer()->withoutOverlapping();

// Başarısız yenilemeler: yeniden deneme, son uyarı, askı ve iptal zinciri.
Schedule::command('billing:run-dunning')->hourly()->onOneServer()->withoutOverlapping();

// Zamanlı hatırlatmalar (deneme bitişi) sabah bir kez.
Schedule::command('billing:send-reminders')->dailyAt('09:00')->onOneServer()->withoutOverlapping();

// Kaybolan webhook'lara karşı sonuçlanmamış ödemeler sağlayıcıdan sorgulanır; karşılanmamış ödenmiş siparişler yeniden denenir.
Schedule::command('billing:reconcile-pending-payments')->everyFifteenMinutes()->onOneServer()->withoutOverlapping();

// Saklama süresi dolan olay yükleri haftalık boşaltılır.
Schedule::command('billing:prune-events')->weeklyOn(0, '03:45')->onOneServer()->withoutOverlapping();
