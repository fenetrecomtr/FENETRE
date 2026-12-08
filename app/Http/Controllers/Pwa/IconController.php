<?php

namespace App\Http\Controllers\Pwa;

use App\Http\Controllers\Controller;
use App\Support\Pwa\BuildFingerprint;
use App\Support\Pwa\IconSet;
use App\Support\Pwa\IconStore;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Marka ikonlarını sunar. Sürümlü adresler içerik adreslidir (bir yıl önbellek) ve yalnızca GÜNCEL sürüm için
 * geçerlidir; eşleşmeyen sürüm 404 alır (rastgele sürümle sınırsız adres üretilemez, bayat içerik değişmez diye saklanmaz). Kök kısayolları (favicon, apple-touch-icon) sürümsüz ve kısa önbellekli sunulur.
 */
class IconController extends Controller
{
    private const IMMUTABLE = 'public, max-age=31536000, immutable';

    private const ROOT_CACHE = 'public, max-age=86400';

    /** Sürümlü ikon: /pwa/icons/{version}/{name}. */
    public function versioned(string $version, string $name, IconStore $store, BuildFingerprint $fingerprint): BinaryFileResponse
    {
        abort_unless($fingerprint->iconVersion() === $version, 404);

        return $this->serve($name, $store, self::IMMUTABLE);
    }

    /** Kök ikonlar: /favicon.ico ve apple-touch-icon yolları. */
    public function root(string $name, IconStore $store): BinaryFileResponse
    {
        return $this->serve($name, $store, self::ROOT_CACHE);
    }

    /** iOS açılış görseli: /pwa/splash/{version}/{width}x{height}.png. */
    public function splash(string $version, int $width, int $height, IconStore $store, BuildFingerprint $fingerprint): BinaryFileResponse
    {
        abort_unless($fingerprint->iconVersion() === $version, 404);
        abort_unless($this->isKnownSplash($width, $height), 404);

        return $this->file($store->splashPath($width, $height), 'image/png', self::IMMUTABLE);
    }

    private function serve(string $name, IconStore $store, string $cacheControl): BinaryFileResponse
    {
        abort_unless(IconSet::has($name), 404);

        $type = $name === IconSet::FAVICON_ICO ? 'image/x-icon' : 'image/png';

        return $this->file($store->path($name), $type, $cacheControl);
    }

    private function file(string $path, string $type, string $cacheControl): BinaryFileResponse
    {
        return response()->file($path, [
            'Content-Type' => $type,
            'Cache-Control' => $cacheControl,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function isKnownSplash(int $width, int $height): bool
    {
        // Tablo CSS pikselidir; görsel aygıt pikseli (CSS piksel x piksel oranı) olarak istenir, iki yönelim de geçerlidir.
        foreach (config('pwa.ios_splash') as [$w, $h, $ratio]) {
            $w *= $ratio;
            $h *= $ratio;

            if (($width === $w && $height === $h) || ($width === $h && $height === $w)) {
                return true;
            }
        }

        return false;
    }
}
