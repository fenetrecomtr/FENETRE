<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Bildirim sistemi genel ayarları: günlük özet (digest) e-postası. Özet, kullanıcının "Bildirim Tercihlerim"
 * sayfasında açtığı düşük ciddiyetli (`info`) olayları tek e-postada toplar; kritik/yüksek olaylar her zaman anında gider.
 */
class NotificationSettings extends Settings
{
    /** Özet gönderimi sistem genelinde açık mı (kapalıyken `info` olaylar normal akışla anında gider). */
    public bool $digest_enabled;

    /** Günlük gönderim saati, UTC "SS:DD" (zamanlayıcı sıklığı kadar sapabilir). */
    public string $digest_send_at;

    public static function group(): string
    {
        return 'notifications';
    }
}
