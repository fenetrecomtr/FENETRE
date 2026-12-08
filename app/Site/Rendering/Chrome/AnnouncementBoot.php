<?php

namespace App\Site\Rendering\Chrome;

/**
 * Kapatılmış duyuru bandının ilk boyamadan ÖNCE gizlenmesini sağlayan `<head>` betiği (yanıp sönme ve CLS olmaz).
 *
 * Sunucu HTML'i herkese aynıdır (sayfa önbelleği çerezden etkilenmez): kapatma kaydı yalnız tarayıcıda okunur. Betik
 * metni sabittir, duyuru kimliği `data-announcement-boot` özniteliğiyle gelir; bu sayede önbellekli (nonce'suz) sayfalarda
 * herkese açık İçerik Güvenliği Politikası onu tek bir özetle (hash) izinler. Kaynak: `resources/js/boot/announcement.js`.
 */
final class AnnouncementBoot
{
    private const SOURCE = 'js/boot/announcement.js';

    private static ?string $script = null;

    /** `<script>` etiketleri arasına olduğu gibi basılan metin. */
    public static function script(): string
    {
        return self::$script ??= trim(str_replace("\r\n", "\n", (string) file_get_contents(resource_path(self::SOURCE))));
    }

    /** CSP `script-src` kaynağı: basılan metnin SHA-256 özeti. */
    public static function cspSource(): string
    {
        return "'sha256-".base64_encode(hash('sha256', self::script(), true))."'";
    }
}
