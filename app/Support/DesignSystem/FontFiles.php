<?php

namespace App\Support\DesignSystem;

use Illuminate\Foundation\Vite;

/**
 * Self-host Geist dosyalarının kök-göreli yolları (PHP tarafının tek kaynağı; CSS karşılığı `resources/css/ds/fonts.css` ve
 * `public/errors/errors.css`). Dizin sürümlüdür ve bir yıl `immutable` önbelleklenir: dosya içeriği değişirse sürüm artar.
 */
final class FontFiles
{
    public const REGULAR = '/fonts/geist/v1/geist-400.woff2';

    public const MEDIUM = '/fonts/geist/v1/geist-500.woff2';

    public const SEMIBOLD = '/fonts/geist/v1/geist-600.woff2';

    /** Yayınlanan tüm ağırlıklar. */
    public const ALL = [self::REGULAR, self::MEDIUM, self::SEMIBOLD];

    /** Sayfa başında ön yüklenenler: gövde ve başlık ağırlığı (en çok iki dosya; her dosya beş dilin harflerini taşır). */
    public const PRELOAD = [self::REGULAR, self::SEMIBOLD];

    /**
     * Ön yüklemenin adresi: Vite geliştirme sunucusu çalışırken stil (ve içindeki yazı tipi adresi) onun kökeninden gelir,
     * ön yükleme de oradan yapılır ki eşleşsin; aksi halde sitenin kendi kökü.
     */
    public static function preloadHref(string $path): string
    {
        $vite = app(Vite::class);

        return $vite->isRunningHot() ? $vite->asset(ltrim($path, '/')) : asset($path);
    }
}
