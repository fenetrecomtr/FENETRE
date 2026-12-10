<?php

namespace App\Services\Comms\Transport;

use Throwable;

/**
 * SMTP hatasının kalıcı (yeniden denemeyle düzelmez) mi geçici mi olduğunu belirler.
 *
 * Karar hata metnine değil SMTP yanıt koduna bakar: Symfony Mailer, sunucu yanıtını istisna kodu olarak taşır;
 * bağlantı hatalarında kod 0'dır. Metin taranırsa "smtp.example.com:587" gibi port numaraları 5xx sanılır.
 */
final class SmtpFailure
{
    /** 5xx yanıt kodu kalıcı reddir (örn. 550 var olmayan posta kutusu). */
    public static function isPermanent(Throwable $exception): bool
    {
        $code = (int) $exception->getCode();

        return $code >= 500 && $code < 600;
    }
}
