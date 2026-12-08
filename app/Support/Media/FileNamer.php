<?php

namespace App\Support\Media;

use Illuminate\Support\Str;

/**
 * Dosya adı temizleyicisi: yüklenen adı küçük harfli, tire ayraçlı ve güvenli hale getirir.
 *
 * Özgün ad anlamını korur (`Logo Büyük.PNG` -> `logo-buyuk.png`); yol ayırıcıları, çift uzantı (`a.php.png` ->
 * `a-php.png`) ve harf/rakam dışı karakterler adda kalmaz. Rastgele ya da özet (hash) ad ÜRETİLMEZ.
 * Çakışma çözümü `UniqueFileName` sınıfındadır.
 */
final class FileNamer
{
    /** Uzantısız ad için üst sınır (karakter). */
    private const MAX_STEM_LENGTH = 120;

    /** Ad temizlenince boş kalırsa kullanılan genel ad. */
    private const FALLBACK = 'file';

    /** Tam dosya adını temizler; uzantı küçük harfe çevrilir ve yalnız harf/rakam içerir. */
    public static function clean(string $fileName): string
    {
        $base = basename(str_replace('\\', '/', $fileName));
        $extension = (string) preg_replace('/[^a-z0-9]/', '', strtolower(pathinfo($base, PATHINFO_EXTENSION)));
        $stem = self::slug(pathinfo($base, PATHINFO_FILENAME));

        return $extension === '' ? $stem : $stem.'.'.$extension;
    }

    /** Uzantısız ad bölümünü temizler (boş kalırsa `file`). */
    public static function slug(string $name): string
    {
        $slug = Str::slug((string) preg_replace('/[._\s]+/u', '-', $name));
        $slug = trim(mb_substr($slug, 0, self::MAX_STEM_LENGTH), '-');

        return $slug === '' ? self::FALLBACK : $slug;
    }

    /** Dosya adının uzantısız bölümü. */
    public static function stem(string $fileName): string
    {
        return pathinfo($fileName, PATHINFO_FILENAME);
    }

    /** Dosya adının uzantısı (nokta olmadan, küçük harf). */
    public static function extension(string $fileName): string
    {
        return strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    }
}
