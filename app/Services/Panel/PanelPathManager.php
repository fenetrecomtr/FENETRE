<?php

namespace App\Services\Panel;

use App\Settings\PanelSettings;
use App\Support\Panel\PanelPath;
use App\Support\Security\SecurityLog;
use App\Support\Seo\SeoEpoch;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/**
 * Panel adresini değiştiren TEK yer (panel eylemi ve `panel:path` komutu). Sıra: doğrula, ayarı yaz, aynayı yaz
 * (yazılamazsa ayar geri alınır), bayat rota önbelleğini at, kuyruk işçilerini yeniden başlat (e-postalardaki panel
 * bağlantıları yeni adresle üretilsin), güvenlik günlüğüne yaz. Yetki denetimi çağıranın işidir.
 */
final class PanelPathManager
{
    public function __construct(private readonly PanelPathValidator $validator) {}

    /**
     * @throws ValidationException Adres kullanılamıyorsa (hata anahtarı `path`).
     * @throws RuntimeException Ayna dosyası yazılamıyorsa.
     */
    public function change(string $path): void
    {
        $settings = $this->freshSettings();
        $from = $settings->path;
        $error = $path === $from ? __('settings.panel_path.errors.unchanged') : $this->validator->errorFor($path);

        if ($error !== null) {
            throw ValidationException::withMessages(['path' => $error]);
        }

        $settings->path = $path;
        $settings->save();

        if (! PanelPath::writeMirror($path)) {
            $settings->path = $from;
            $settings->save();

            throw new RuntimeException(__('settings.panel_path.errors.storage'));
        }

        $this->afterChange($from, $path);
    }

    /**
     * Kurtarma: varsayılan adrese döner. Veritabanı yazılamasa bile ayna yazılır, böylece panel yeniden açılır.
     *
     * @return bool Ayar veritabanına da yazılabildiyse true.
     *
     * @throws RuntimeException Ayna dosyası yazılamıyorsa.
     */
    public function reset(): bool
    {
        $from = PanelPath::resolve();
        $saved = true;

        try {
            $settings = $this->freshSettings();
            $from = $settings->path;
            $settings->path = PanelPath::DEFAULT;
            $settings->save();
        } catch (Throwable $exception) {
            report($exception);
            $saved = false;
        }

        if (! PanelPath::writeMirror(PanelPath::DEFAULT)) {
            throw new RuntimeException(__('settings.panel_path.errors.storage'));
        }

        $this->afterChange($from, PanelPath::DEFAULT);

        return $saved;
    }

    /** Uzun yaşayan süreçte bayat kalmasın diye kayıtlı değer yeniden okunur. */
    private function freshSettings(): PanelSettings
    {
        $settings = app(PanelSettings::class);
        $settings->refresh();

        return $settings;
    }

    private function afterChange(string $from, string $to): void
    {
        $this->discardRouteCache($to);

        // Aşağıdakiler yardımcı adımlardır: başarısız olsalar da adres değişikliği geçerlidir.
        rescue(fn () => Artisan::call('queue:restart'));
        rescue(fn () => SeoEpoch::bump());
        rescue(fn () => SecurityLog::security('panel_path_changed', null, ['from' => $from, 'to' => $to]));
    }

    /** Yeni adres için daha önceden kalmış rota önbelleği eski kodu taşıyor olabilir; atılır. */
    private function discardRouteCache(string $path): void
    {
        $file = PanelPath::routeCacheFile($path);

        if (! is_file($file)) {
            return;
        }

        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($file, true);
        }

        @unlink($file);
    }
}
