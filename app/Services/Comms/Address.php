<?php

namespace App\Services\Comms;

use App\Enums\Comms\MessageChannel;

/**
 * Alıcı adresi yardımcıları: normalleştirme, aranabilir özet (HMAC) ve ekranda maskeleme.
 * Adresin kendisi hiçbir yerde düz metin saklanmaz; eşleştirme özet üzerinden yapılır.
 */
final class Address
{
    /** Adresi kanalına göre kanonik biçime getirir (e-posta: küçük harf; telefon: E.164 benzeri `+905...`). */
    public static function normalize(MessageChannel $channel, string $address): string
    {
        return $channel === MessageChannel::Sms ? self::normalizePhone($address) : self::normalizeEmail($address);
    }

    public static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    /**
     * Telefonu `+<ülke><numara>` biçimine getirir: boşluk/parantez/tire atılır, `00` öneki `+` olur, başta tek `0` varsa
     * varsayılan ülke öneki eklenir. Doğrulama (geçerli numara mı) sürücü katmanının işidir.
     */
    public static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/[^\d+]/', '', trim($phone)) ?? '';

        if (str_starts_with($digits, '00')) {
            return '+'.substr($digits, 2);
        }

        if (str_starts_with($digits, '+')) {
            return '+'.preg_replace('/\D/', '', $digits);
        }

        if (str_starts_with($digits, '0')) {
            return (string) config('comms.sms.default_country_prefix').ltrim($digits, '0');
        }

        return $digits === '' ? '' : '+'.$digits;
    }

    /** Normalleştirilmiş adresin HMAC-SHA256 özeti; anahtar `comms.address_hash_key`ten (boşsa APP_KEY'den) türer, özetten adres geri çıkmaz. */
    public static function hash(MessageChannel $channel, string $address): string
    {
        $secret = config('comms.address_hash_key');
        $key = hash('sha256', 'comms.address|'.(filled($secret) ? $secret : config('app.key')));

        return hash_hmac('sha256', $channel->value.'|'.self::normalize($channel, $address), $key);
    }

    /** Ekranda gösterilecek maskeli adres (`a***@example.com`, `+90 5** *** 38 73`). */
    public static function mask(string $address, MessageChannel $channel): string
    {
        return $channel === MessageChannel::Sms ? self::maskPhone($address) : self::maskEmail($address);
    }

    public static function maskEmail(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');

        if ($domain === '') {
            return str_repeat('*', 3);
        }

        return mb_substr($local, 0, 1).'***@'.$domain;
    }

    public static function maskPhone(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone) ?? '';

        if (strlen($digits) < 6) {
            return '***';
        }

        return '+'.substr($digits, 0, 2).' '.substr($digits, 2, 1).str_repeat('*', max(strlen($digits) - 5, 1)).' '.substr($digits, -2);
    }
}
