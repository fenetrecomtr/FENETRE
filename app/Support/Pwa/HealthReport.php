<?php

namespace App\Support\Pwa;

use App\Settings\GeneralSettings;
use App\Settings\PwaSettings;

/**
 * Kurulabilirlik ön kontrolü: ayar sayfasındaki "Durum Kontrolü" bölümünün veri kaynağı.
 * Yalnızca sunucu tarafında doğrulanabilen koşulları denetler; tarayıcı kurulabilirliği Playwright/CDP ile sınanır.
 */
final class HealthReport
{
    private const HEX_COLOR = '/^#[0-9a-fA-F]{6}\z/D';

    public function __construct(
        private readonly PwaSettings $settings,
        private readonly GeneralSettings $general,
        private readonly BuildFingerprint $fingerprint,
    ) {}

    /**
     * Bilgi satırları: etiket anahtarı => değer.
     *
     * @return array<string, string>
     */
    public function details(): array
    {
        return [
            'manifest_url' => route(PwaSurface::Admin->manifestRoute(), [], false),
            'sw_url' => route(PwaSurface::Admin->serviceWorkerRoute(), [], false),
            'scope' => PwaSurface::Admin->scope(),
            'icon_version' => $this->fingerprint->iconVersion(),
        ];
    }

    /**
     * Kontrol listesi: anahtar => geçti mi.
     *
     * @return array<string, bool>
     */
    public function checks(): array
    {
        $icons = IconSet::all();

        return [
            'name' => filled($this->general->site_name),
            'icon_192' => isset($icons['icon-192.png'], $icons['maskable-192.png']),
            'icon_512' => isset($icons['icon-512.png'], $icons['maskable-512.png']),
            'https' => request()->isSecure() || in_array(request()->getHost(), ['localhost', '127.0.0.1'], true),
            'colors' => $this->colorsValid(),
            'twa' => $this->twaValid(),
        ];
    }

    private function colorsValid(): bool
    {
        foreach ([$this->settings->theme_color, $this->settings->theme_color_dark, $this->settings->background_color] as $color) {
            if (! preg_match(self::HEX_COLOR, $color)) {
                return false;
            }
        }

        return true;
    }

    /** TWA alanları ya hep boş ya da paket adı + en az bir geçerli parmak izi birlikte dolu olmalıdır. */
    private function twaValid(): bool
    {
        $hasPackage = filled($this->settings->twa_package_name);
        $hasFingerprints = $this->settings->twa_sha256_fingerprints !== [];

        return $hasPackage === $hasFingerprints;
    }
}
