<?php

namespace App\Support\Ops;

/**
 * İstisna iletilerindeki ve günlük metinlerindeki gizli değerleri maskeler. Veritabanı/HTTP istemci hataları
 * bağlantı dizgisini, `Authorization` başlığını ya da lisans anahtarını ileti içinde taşıyabilir; bu sınıf bunları
 * günlüğe/bildirime yazılmadan önce temizler.
 *
 * Maskelenenler: `Bearer` belirteçleri, `anahtar=değer` / `anahtar: değer` biçimindeki gizli alanlar (parola, sır,
 * belirteç, API anahtarı, yetkilendirme), adres içindeki kullanıcı:parola bilgisi ve 5x5 lisans anahtarları.
 */
final class ExceptionContextSanitizer
{
    /** Gizli sayılan alan adı sözcükleri (`key=value` / `key: value` kalıbında). */
    private const SECRET_FIELDS = 'password|passwd|pwd|secret|token|api[_-]?key|private[_-]?key|authorization|signature|credential';

    /** 5x5 Crockford base32 lisans anahtarı (I, L, O, U yok). */
    private const LICENSE_KEY = '/\b[0-9A-HJKMNP-TV-Z]{5}(?:-[0-9A-HJKMNP-TV-Z]{5}){4}\b/';

    /** @param  string|null  $mask  Yerine yazılacak metin; verilmezse `ops.logging.mask` yapılandırması (tek kaynak). */
    public static function sanitize(string $text, ?string $mask = null): string
    {
        $mask ??= (string) config('ops.logging.mask');

        $patterns = [
            '/(Bearer\s+)[A-Za-z0-9._~+\/=-]+/i' => '$1'.$mask,
            '/((?:'.self::SECRET_FIELDS.')[\w-]*["\']?\s*[=:]\s*["\']?)[^\s"\'&,;]+/i' => '$1'.$mask,
            '#(://)[^/\s:@]+:[^@\s/]+@#' => '$1'.$mask.'@',
            self::LICENSE_KEY => $mask,
        ];

        return preg_replace(array_keys($patterns), array_values($patterns), $text) ?? $text;
    }
}
