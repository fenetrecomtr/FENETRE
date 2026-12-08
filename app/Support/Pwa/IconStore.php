<?php

namespace App\Support\Pwa;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Throwable;

/**
 * Üretilen ikonların diskteki deposu: storage/app/pwa/icons/{sürüm}/{ad}. İkonlar ilk istekte tembel üretilir;
 * yazma geçici dosya + rename ile yapılır (eşzamanlı isteklerde yarım dosya okunmaz).
 *
 * Tembel üretim oturumsuz rotalardan tetiklenir; ağır işin tekrarlanmaması için üretim kilitle tek isteğe indirilir ve
 * başarısız üretim kısa süre negatif önbelleğe alınır (bu sürede istekler 503 alır, üretim yeniden denenmez).
 */
final class IconStore
{
    /** Başarısız üretimden sonra yeniden denemeden önce beklenecek süre (saniye). */
    private const FAILURE_TTL = 60;

    /** Eşzamanlı üretimde kilit ömrü ve bekleme üst sınırı (saniye). */
    private const LOCK_SECONDS = 30;

    public function __construct(
        private readonly IconRenderer $renderer,
        private readonly BuildFingerprint $fingerprint,
    ) {}

    /** İkonun mutlak yolu; yoksa üretir. */
    public function path(string $name): string
    {
        $path = $this->directory($this->fingerprint->iconVersion()).'/'.$name;

        $this->ensure($path, fn (): string => $this->renderer->render($name));

        return $path;
    }

    /** iOS açılış görselinin mutlak yolu; yoksa üretir. */
    public function splashPath(int $width, int $height): string
    {
        $path = $this->directory($this->fingerprint->iconVersion()).'/splash-'.$width.'x'.$height.'.png';

        $this->ensure($path, fn (): string => $this->renderer->splash($width, $height));

        return $path;
    }

    /** Tüm ikonları (yeniden) üretir; mevcut sürümün dosyalarının üzerine yazar. */
    public function regenerate(): int
    {
        $directory = $this->directory($this->fingerprint->iconVersion());
        $names = [...array_keys(IconSet::all()), IconSet::FAVICON_ICO];

        foreach ($names as $name) {
            $this->write($directory.'/'.$name, $this->renderer->render($name));
        }

        return count($names);
    }

    /** Geçerli sürüm dışındaki sürüm dizinlerini siler; silinen dizin sayısını döndürür. */
    public function prune(): int
    {
        $current = $this->fingerprint->iconVersion();
        $removed = 0;

        foreach (File::directories($this->root()) as $directory) {
            if (basename($directory) !== $current) {
                File::deleteDirectory($directory);
                $removed++;
            }
        }

        return $removed;
    }

    /**
     * Dosya yoksa kilit altında üretir. Yakın zamanda başarısız olduysa yeniden denemeden 503 döner.
     *
     * @param  callable(): string  $generate
     */
    private function ensure(string $path, callable $generate): void
    {
        if (is_file($path)) {
            return;
        }

        $failureKey = 'pwa:icon-failed:'.sha1($path);

        if (Cache::has($failureKey)) {
            throw new ServiceUnavailableHttpException(self::FAILURE_TTL);
        }

        try {
            Cache::lock('pwa:icon-lock:'.sha1($path), self::LOCK_SECONDS)->block(self::LOCK_SECONDS, function () use ($path, $generate): void {
                // Kilidi beklerken başka istek üretmiş olabilir.
                if (! is_file($path)) {
                    $this->write($path, $generate());
                }
            });
        } catch (Throwable $exception) {
            Cache::put($failureKey, true, self::FAILURE_TTL);
            report($exception);

            throw new ServiceUnavailableHttpException(self::FAILURE_TTL);
        }
    }

    private function root(): string
    {
        $root = storage_path('app/'.config('pwa.icon_directory'));
        File::ensureDirectoryExists($root);

        return $root;
    }

    private function directory(string $version): string
    {
        $directory = $this->root().'/'.$version;
        File::ensureDirectoryExists($directory);

        return $directory;
    }

    private function write(string $path, string $contents): void
    {
        $temporary = tempnam(dirname($path), '.tmp');
        file_put_contents($temporary, $contents);
        chmod($temporary, 0644);
        rename($temporary, $path);
    }
}
