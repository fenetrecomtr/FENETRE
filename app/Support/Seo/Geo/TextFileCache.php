<?php

namespace App\Support\Seo\Geo;

use App\Models\SeoTextFile;
use App\Support\Seo\SeoEpoch;
use Illuminate\Support\Facades\Cache;

/**
 * Üretilen metin dosyalarının önbelleği.
 * Anahtar; yol, dosya sürümü ve `SeoEpoch` sayacından oluşur. Girdi olan her şey (ayarlar, katalog, dosyalar)
 * sayacı artırdığı için anahtar kendiliğinden değişir; isabet tek bir sayaç okumasına iner.
 * Sayaç tetiklemeyen değişiklikler (örn. plan-modül eşlemesi) en geç gövde ömrü dolunca yansır.
 */
final class TextFileCache
{
    public function __construct(private readonly TextFileRenderer $renderer) {}

    /** Etkin dosya yolları; kayıtsız yollar veritabanına hiç gitmeden elenir (negatif önbellek). */
    public function isServable(string $path): bool
    {
        $paths = Cache::remember(
            'seo:paths:'.SeoEpoch::current(),
            (int) config('seo.cache_seconds'),
            fn (): array => SeoTextFile::query()->where('is_enabled', true)->pluck('path')->all(),
        );

        return in_array($path, $paths, true);
    }

    /** Dosyanın yayımlanacak gövdesi. */
    public function body(SeoTextFile $file): string
    {
        return Cache::remember(
            'seo:file:'.sha1($file->path).':'.$file->version.':'.SeoEpoch::current(),
            (int) config('seo.cache_seconds'),
            fn (): string => $this->renderer->render($file),
        );
    }

    /** Güçlü ETag: gövdenin SHA-256 özetinin ilk 16 karakteri. */
    public function etag(string $body): string
    {
        return '"sha256-'.substr(hash('sha256', $body), 0, 16).'"';
    }
}
