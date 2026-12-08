<?php

namespace App\Support\Pwa;

use App\Settings\PwaSettings;
use App\Settings\SeoSettings;
use App\Support\DesignSystem\TokenCatalog;

/**
 * Genel sitenin tek `theme-color` değeri (sayfa metası, site manifesti, site çevrimdışı sayfası). Zincir:
 * SEO ayarındaki tema rengi; yoksa, gönderilmiş uygulama varsayılanından (`#000000`) farklıysa PWA tema rengi;
 * o da yoksa sayfa zemini (`--color-background`). Yönetim paneli yüzeyi bu zinciri KULLANMAZ (PWA ayarı aynen geçer);
 * marka vurgusu da buraya beslenmez.
 */
final class SiteThemeColor
{
    /** `database/settings` içindeki PWA tema rengi varsayılanı: panelde hiç seçilmemiş demektir. */
    private const SHIPPED_PWA_DEFAULT = '#000000';

    public function __construct(
        private readonly SeoSettings $seo,
        private readonly PwaSettings $pwa,
        private readonly TokenCatalog $tokens,
    ) {}

    public function resolve(): string
    {
        if (filled($this->seo->theme_color)) {
            return (string) $this->seo->theme_color;
        }

        if (filled($this->pwa->theme_color) && strcasecmp($this->pwa->theme_color, self::SHIPPED_PWA_DEFAULT) !== 0) {
            return $this->pwa->theme_color;
        }

        return $this->tokens->color('color-background');
    }
}
