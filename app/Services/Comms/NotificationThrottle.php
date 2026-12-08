<?php

namespace App\Services\Comms;

use App\Enums\Comms\NotificationEvent;
use App\Enums\Comms\NotificationSeverity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Fırtına bastırma: aynı olay + konu + alıcı için pencere (dakika) içinde tek bildirim gider.
 * Bastırılan tekrarlar sayılır; pencere sonrası gelen bildirim "N kez tekrarladı" bilgisini taşıyabilir.
 * Kritik olaylar ve penceresi tanımsız (0) olaylar bastırılmaz.
 */
class NotificationThrottle
{
    /**
     * Bildirimin şimdi gönderilmesine izin verir mi? Verirse pencereyi açar ve biriken tekrar sayısını döndürür.
     *
     * @return int|null Gönderilebilirse biriken bastırılmış tekrar sayısı (0 olabilir); bastırıldıysa null
     */
    public function attempt(NotificationEvent $event, Recipient $recipient, ?Model $subject): ?int
    {
        $window = $event->spec()->throttleMinutes;

        if ($window <= 0 || $event->spec()->severity === NotificationSeverity::Critical) {
            return 0;
        }

        $key = $this->key($event, $recipient, $subject);

        if (! Cache::add($key.':open', true, now()->addMinutes($window))) {
            Cache::add($key.':count', 0, now()->addMinutes($window * 2));
            Cache::increment($key.':count');

            return null;
        }

        $repeated = (int) Cache::pull($key.':count', 0);

        return $repeated;
    }

    private function key(NotificationEvent $event, Recipient $recipient, ?Model $subject): string
    {
        return implode(':', [
            'comms.throttle',
            $event->value,
            $subject ? $subject->getMorphClass().'.'.$subject->getKey() : 'none',
            $recipient->key(),
        ]);
    }
}
