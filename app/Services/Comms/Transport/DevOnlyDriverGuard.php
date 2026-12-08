<?php

namespace App\Services\Comms\Transport;

/**
 * Yalnız geliştirme/test için olan sürücülerin (`log`, `null`, Laravel `log`/`array` mailer'ı) üretimde "gönderildi"
 * kaydı bırakmasını engeller: gerçekte hiçbir ileti gitmez, ama kayıt başarılı görünürse müşteri parola sıfırlama
 * ya da lisans iletisini hiç almadan sorun fark edilmez. Üretimde bu sürücüler kalıcı hata verir ve gönderim günlüğünde
 * `failed` olarak, nedeniyle birlikte görünür; sağlık denetimleri de aynı metinle uyarabilir.
 */
final class DevOnlyDriverGuard
{
    /** Gönderimi gerçekten yapmayan Laravel mailer taşıyıcıları. */
    private const NON_DELIVERING_MAILERS = ['log', 'array'];

    /** Üretimde bu sürücü kullanılamaz mı? */
    public static function blocked(): bool
    {
        return app()->isProduction();
    }

    /** Üretimde gerçek göndermeyen bir Laravel mailer'ı mı seçili? */
    public static function mailerBlocked(?string $mailer): bool
    {
        if (! self::blocked()) {
            return false;
        }

        $name = $mailer ?: (string) config('mail.default');

        return in_array(config("mail.mailers.{$name}.transport"), self::NON_DELIVERING_MAILERS, true);
    }

    /** Hata iletisi (sır içermez). */
    public static function reason(string $driver): string
    {
        return "Driver '{$driver}' only records messages and is not allowed in production; configure a real provider.";
    }
}
