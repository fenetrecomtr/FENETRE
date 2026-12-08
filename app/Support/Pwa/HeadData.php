<?php

namespace App\Support\Pwa;

use App\Settings\PwaSettings;

/**
 * <head> parçasının (pwa.panel-head / pwa.site-head) veri kaynağı: bağlantı adresleri, meta değerleri ve
 * istemci betiğinin okuduğu JSON yapılandırması.
 */
final class HeadData
{
    public function __construct(
        private readonly PwaSettings $settings,
        private readonly BuildFingerprint $fingerprint,
        private readonly ManifestBuilder $manifest,
        private readonly SiteThemeColor $siteThemeColor,
    ) {}

    /** @return array<string, mixed> */
    public function for(PwaSurface $surface): array
    {
        $version = $this->fingerprint->iconVersion();
        $icon = fn (string $name): string => route('pwa.icon', ['version' => $version, 'name' => $name], false);
        $enabled = $surface->isEnabled($this->settings);
        $themeColor = $surface === PwaSurface::Site ? $this->siteThemeColor->resolve() : $this->settings->theme_color;

        return [
            'enabled' => $enabled,
            'manifestUrl' => $enabled ? route($surface->manifestRoute(), [], false) : null,
            'themeColor' => $themeColor,
            'themeColorDark' => $this->settings->theme_color_dark,
            'title' => $this->manifest->shortName(),
            'favicon16' => $icon('favicon-16.png'),
            'favicon32' => $icon('favicon-32.png'),
            'appleTouchIcon' => $icon('apple-touch-icon.png'),
            'splash' => $this->settings->ios_splash_enabled ? $this->splashLinks($version) : [],
            'config' => $this->clientConfig($surface, $enabled),
        ];
    }

    /** @return array<string, mixed> */
    private function clientConfig(PwaSurface $surface, bool $enabled): array
    {
        return [
            'enabled' => $enabled,
            'surface' => $surface->value,
            'swUrl' => route($surface->serviceWorkerRoute(), [], false),
            'scope' => $surface->scope(),
            'buildId' => $this->fingerprint->buildId(),
            'tvMode' => $this->settings->tv_mode,
            'themeColor' => $this->settings->theme_color,
            'themeColorDark' => $this->settings->theme_color_dark,
            'messages' => __('pwa.client'),
        ];
    }

    /**
     * iOS açılış görseli bağlantıları: her aygıt boyutu için dikey ve yatay.
     *
     * @return list<array{media: string, href: string}>
     */
    private function splashLinks(string $version): array
    {
        $links = [];

        foreach (config('pwa.ios_splash') as [$width, $height, $ratio]) {
            foreach ([['portrait', $width, $height], ['landscape', $height, $width]] as [$orientation, $w, $h]) {
                $links[] = [
                    'media' => "(device-width: {$width}px) and (device-height: {$height}px) and (-webkit-device-pixel-ratio: {$ratio}) and (orientation: {$orientation})",
                    'href' => route('pwa.splash', ['version' => $version, 'width' => $w * $ratio, 'height' => $h * $ratio], false),
                ];
            }
        }

        return $links;
    }
}
