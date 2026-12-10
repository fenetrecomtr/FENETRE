<?php

namespace App\Http\Controllers\Pwa;

use App\Http\Controllers\Controller;
use App\Settings\GeneralSettings;
use App\Settings\PwaSettings;
use App\Site\Routing\SiteUrlPolicy;
use App\Support\DesignSystem\TokenCatalog;
use App\Support\Pwa\BuildFingerprint;
use App\Support\Pwa\Color;
use App\Support\Pwa\SiteThemeColor;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Çevrimdışı yedek sayfası: bağımsız HTML, beş dil bir arada, çerezsiz ve dizinlenmez. Yönetim yüzeyi kendi bağımsız (satır içi
 * stilli) sayfasını, genel site yüzeyi tasarım sisteminin sade hata görünümünü kullanır; yüzey rotanın varsayılanından gelir.
 */
class OfflinePageController extends Controller
{
    public function __construct(private readonly SiteUrlPolicy $policy) {}

    public function __invoke(Request $request, GeneralSettings $general, PwaSettings $settings, BuildFingerprint $fingerprint): Response
    {
        $html = $request->route('surface') === 'site'
            ? $this->site($general, $fingerprint)
            : $this->admin($general, $settings);

        return new Response($html, 200, [
            'Content-Type' => 'text/html; charset=utf-8',
            'Cache-Control' => 'public, max-age=3600',
            'X-Robots-Tag' => 'noindex',
        ]);
    }

    private function admin(GeneralSettings $general, PwaSettings $settings): string
    {
        $tokens = app(TokenCatalog::class);

        return view('pwa.offline', [
            'siteName' => $general->site_name,
            'defaultLocale' => $this->policy->defaultLocale(),
            'locales' => array_keys(config('locales.supported')),
            'themeColor' => $settings->theme_color,
            'onThemeColor' => Color::contrastingText($settings->theme_color),
            'themeColorDark' => $settings->theme_color_dark,
            'backgroundColor' => $settings->background_color,
            // Metin renkleri ve yazı tipi tasarım sistemi token'ından gelir (satır içi stil CSS değişkenini okuyamaz).
            'textColor' => $tokens->color('color-foreground'),
            'mutedColor' => $tokens->color('color-muted-foreground'),
            'textColorDark' => $tokens->color('color-muted'),
            'mutedColorDark' => $tokens->color('neutral-300'),
            'fontFamily' => (string) $tokens->value('font-sans'),
        ])->render();
    }

    /** Site yüzeyi: marka adı ve ikon panelden gelir; tema rengi site zincirindendir (`SiteThemeColor`). */
    private function site(GeneralSettings $general, BuildFingerprint $fingerprint): string
    {
        return view('pwa.site-offline', [
            'siteName' => $general->site_name,
            'defaultLocale' => $this->policy->defaultLocale(),
            'locales' => array_keys(config('locales.supported')),
            'themeColor' => app(SiteThemeColor::class)->resolve(),
            'iconUrl' => route('pwa.icon', ['version' => $fingerprint->iconVersion(), 'name' => 'icon-192.png'], false),
            'languageCookie' => (string) config('site_chrome.language_cookie'),
        ])->render();
    }
}
