<?php

namespace App\Support\DesignSystem;

/**
 * Görünüm alanı etiketini tanıyan tarayıcılarda tamamlayan küçük klasik betiğin sürümlü adresi (`public/boot/viewport.js`).
 * Ertelemesiz, `<meta name="viewport">` etiketinin hemen ardından çalışmalıdır. Dış dosya olduğundan İçerik Güvenliği
 * Politikası `'self'` ile izinler; satır içi betik gerekmez.
 */
final class ViewportBoot
{
    private const FILE = 'boot/viewport.js';

    private static ?string $version = null;

    public static function url(): string
    {
        self::$version ??= substr((string) hash_file('sha256', public_path(self::FILE)), 0, 12);

        return asset(self::FILE).'?v='.self::$version;
    }
}
