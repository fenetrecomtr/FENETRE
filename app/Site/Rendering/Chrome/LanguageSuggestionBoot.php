<?php

namespace App\Site\Rendering\Chrome;

/**
 * Dil önerisi bandını ilk boyamadan önce gösteren küçük klasik betiğin sürümlü adresi (`public/boot/language-suggestion.js`).
 * Modül paketine girmez: ertelemesiz, bandın hemen ardından çalışmalıdır. Dış dosya olduğundan İçerik Güvenliği Politikası
 * `'self'` ile izinler; satır içi betik gerekmez.
 */
final class LanguageSuggestionBoot
{
    private const FILE = 'boot/language-suggestion.js';

    private static ?string $version = null;

    public static function url(): string
    {
        self::$version ??= substr((string) hash_file('sha256', public_path(self::FILE)), 0, 12);

        return asset(self::FILE).'?v='.self::$version;
    }
}
