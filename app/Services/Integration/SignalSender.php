<?php

namespace App\Services\Integration;

use App\Enums\Comms\NotificationEvent;
use App\Services\Comms\NotificationDispatcher;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Entegrasyon dinleyicilerinin bildirim hattına açılan tek kapısı.
 *
 * Alan olayları (lisans, ödeme, izleme, sistem) burada katalog olayına çevrilip `NotificationDispatcher`'a verilir;
 * kanal, tercih, bastırma ve şablon kararları dağıtıcıdadır, burada kopyalanmaz.
 *
 * Çift gönderim koruması: dağıtıcı `dedupe` anahtarını yalnız e-posta/SMS kaydında uygular, panel içi bildirimde uygulamaz.
 * Zamanlanmış taramalar ve yeniden denenen işler aynı olayı tekrar ürettiğinden, aynı olay + anahtar çifti burada
 * (kalıcı önbellek kilidiyle) bir kez geçirilir. Gönderim hattı hata verirse kilit bırakılır ve sonraki deneme çalışır.
 * Bildirim hattındaki bir sorun tetikleyen iş akışını (lisans oluşturma, ödeme, izleme) bozmaz: hata günlüğe yazılır.
 */
final class SignalSender
{
    /** Gönderilmiş olay anahtarlarının hatırlanma süresi (gün); en uzun hatırlatma aralığından (30 gün) uzundur. */
    private const MEMORY_DAYS = 45;

    public function __construct(private readonly NotificationDispatcher $dispatcher) {}

    /**
     * Olayı gönderir; tekrar eden ya da gönderim hattı hata veren çağrıda false döner.
     *
     * @param  array<string, mixed>  $context  `NotificationDispatcher::dispatch` bağlamı
     */
    public function send(NotificationEvent $event, array $context): bool
    {
        $lock = isset($context['dedupe']) ? 'integration:signal:'.hash('sha256', $event->value.'|'.$context['dedupe']) : null;

        if ($lock !== null && ! Cache::add($lock, true, now()->addDays(self::MEMORY_DAYS))) {
            return false;
        }

        try {
            $result = $this->dispatcher->dispatch($event, $context);
        } catch (Throwable $exception) {
            Log::warning('integration.signal_failed', ['event' => $event->value, 'exception' => $exception::class, 'message' => $exception->getMessage()]);
            $result = null;
        }

        if ($result === null || $result->failed) {
            $lock !== null && Cache::forget($lock);

            return false;
        }

        return true;
    }
}
