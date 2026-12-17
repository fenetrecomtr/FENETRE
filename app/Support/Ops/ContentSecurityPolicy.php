<?php

namespace App\Support\Ops;

use App\Services\Billing\Gateways\ProviderRedirectOrigins;
use App\Site\Forms\FormCaptcha;
use App\Site\Rendering\Chrome\AnnouncementBoot;
use App\Site\Settings\SpeculationRules;
use Illuminate\Support\Facades\Vite;

/**
 * İçerik Güvenliği Politikası (CSP) üretici.
 *
 * İki politika vardır:
 *  - Yönetim paneli (Filament + Livewire + Alpine): bu çerçeveler satır içi betik/stil ve Alpine ifade
 *    değerlendirmesi kullandığı için `'unsafe-inline'`/`'unsafe-eval'` gerekir; yine de `object-src`, `base-uri`,
 *    `form-action` ve `frame-ancestors` kısıtlıdır.
 *  - Herkese açık site: özetle (hash) izinlenen sabit duyuru betiği (`AnnouncementBoot`) ve ön getirme kuralları
 *    (`SpeculationRules`) dışında satır içi betik/stil yoktur;
 *    varlıklar yalnız kendi kökeninden (ve yapılandırılmış ek kökenlerden) yüklenir, tam sayfa önbelleğindeki sayfalar bu yüzden
 *    isteğe özgü değer taşımaz. Satır içi blok gerektiren önbelleksiz sayfalarda (`CspNonce::begin()` kuralları) ara katman
 *    (`App\Http\Middleware\SecurityHeaders`) istek başına nonce üretip hem başlığa hem satır içi `<script>`/`<style>` etiketlerine
 *    yazar. Nonce yalnız herkese açık politikada kullanılır (Livewire çalıştıran genel sayfalar ayrıca `'unsafe-eval'` alır, bkz.
 *    `config/security.php`): panel politikasında nonce bulunsaydı tarayıcı `'unsafe-inline'` değerini yok sayar ve Filament/Livewire
 *    çalışmazdı.
 *
 * Kök dizinden bağımsız çalışır: köken listeleri `config/ops.php` içinden gelir, alan adı koda yazılmaz.
 */
final class ContentSecurityPolicy
{
    /** Panel (Filament/Livewire/Alpine) için politika metni. */
    public static function forPanel(): string
    {
        $dev = self::viteDevOrigin();
        $devSources = $dev === null ? [] : [$dev];
        $devSockets = $dev === null ? [] : [preg_replace('#^http#', 'ws', $dev)];

        return self::compile([
            'default-src' => ["'self'"],
            'script-src' => ["'self'", "'unsafe-inline'", "'unsafe-eval'", ...$devSources, ...self::extra('extra_script_sources')],
            'style-src' => ["'self'", "'unsafe-inline'", ...$devSources],
            'img-src' => ["'self'", 'data:', 'blob:', ...self::extra('panel_image_sources')],
            'font-src' => ["'self'", 'data:', ...$devSources],
            'connect-src' => ["'self'", ...self::realtime(), ...$devSources, ...$devSockets, ...self::extra('extra_connect_sources')],
            'media-src' => ["'self'", 'blob:'],
            'worker-src' => ["'self'", 'blob:'],
            'manifest-src' => ["'self'"],
            'frame-src' => ["'self'", ...self::extra('extra_frame_sources')],
            'object-src' => ["'none'"],
            'base-uri' => ["'self'"],
            'form-action' => ["'self'", ...self::extra('extra_form_action_sources')],
            'frame-ancestors' => ["'self'"],
        ]);
    }

    /**
     * Herkese açık site için politika metni (denetimsiz satır içi betik/stil yok).
     *
     * @param  string|null  $nonce  Bu istek için üretilen nonce; verilirse betik ve stil kaynaklarına eklenir.
     * @param  bool  $allowEval  Livewire çalıştıran sayfalar için `'unsafe-eval'` (bkz. `config/security.php` -> `csp.eval_routes`).
     * @param  bool  $frameSelf  Sayfa kendi kökeninden çerçeve gömer (yalnız yerel tasarım sistemi kataloğunun genişlik önizlemesi).
     */
    public static function forPublic(?string $nonce = null, bool $allowEval = false, bool $frameSelf = false): string
    {
        $dev = self::viteDevOrigin();
        $devSources = $dev === null ? [] : [$dev];
        $devSockets = $dev === null ? [] : [preg_replace('#^http#', 'ws', $dev)];
        $nonceSources = $nonce === null ? [] : ["'nonce-{$nonce}'"];
        $evalSources = $allowEval ? ["'unsafe-eval'"] : [];
        $captcha = self::captcha();
        $frames = [...($frameSelf ? ["'self'"] : []), ...$captcha, ...self::extra('extra_frame_sources')];

        return self::compile([
            'default-src' => ["'none'"],
            'script-src' => ["'self'", ...$nonceSources, AnnouncementBoot::cspSource(), ...SpeculationRules::cspSources(), ...$evalSources, ...$devSources, ...$captcha, ...self::extra('extra_script_sources')],
            'style-src' => ["'self'", ...$nonceSources, ...$devSources],
            'img-src' => ["'self'", 'data:'],
            'font-src' => ["'self'", ...$devSources],
            'connect-src' => ["'self'", ...$devSources, ...$devSockets, ...self::extra('extra_connect_sources')],
            'media-src' => ["'self'"],
            'worker-src' => ["'self'"],
            'manifest-src' => ["'self'"],
            'frame-src' => $frames ?: ["'none'"],
            'object-src' => ["'none'"],
            'base-uri' => ["'self'"],
            // Ödeme akışı POST sonrası sağlayıcıya yönlendirir; Chromium `form-action`'ı yönlendirmelere de uygular.
            // Etkin sağlayıcının kökeni yapılandırmadan türetilir; ek kökenler `CSP_EXTRA_FORM_ACTION_SOURCES` ile gelir.
            'form-action' => ["'self'", ...(new ProviderRedirectOrigins)->origins(), ...self::extra('extra_form_action_sources')],
            'frame-ancestors' => ["'self'"],
        ]);
    }

    /**
     * Bot doğrulaması yapılandırılmışsa (site/API ya da ödeme formu anahtarları) bileşen betiğinin kökeni; betik ve çerçeve
     * kaynağıdır. Yapılandırılmamışsa politika sıkı kalır.
     *
     * @return list<string>
     */
    private static function captcha(): array
    {
        $configured = (config('api.turnstile.enabled') && filled(config('api.turnstile.site_key')))
            || (filled(config('billing.checkout.turnstile.site_key')) && filled(config('billing.checkout.turnstile.secret_key')));

        if (! $configured) {
            return [];
        }

        $parts = parse_url(FormCaptcha::configuredScriptUrl());

        return isset($parts['host']) ? ['https://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '')] : [];
    }

    /**
     * Yönerge dizisini başlık metnine çevirir; rapor adresi varsa ekler.
     *
     * @param  array<string, list<string>>  $directives
     */
    private static function compile(array $directives): string
    {
        $parts = [];

        foreach ($directives as $name => $sources) {
            $parts[] = $name.' '.implode(' ', array_unique($sources));
        }

        // Rapor adresi: yapılandırılmamışsa uygulamanın kendi alıcısı (`/csp-report`); böylece report-only kipi veri toplar.
        $reportUri = config('ops.security_headers.csp_report_uri');
        $parts[] = 'report-uri '.(is_string($reportUri) && $reportUri !== '' ? $reportUri : route('ops.csp-report', absolute: false));

        return implode('; ', $parts);
    }

    /**
     * Yapılandırmadaki ek köken listesi.
     *
     * @return list<string>
     */
    private static function extra(string $key): array
    {
        return array_values(array_filter((array) config("ops.security_headers.{$key}")));
    }

    /**
     * Gerçek zamanlı kanal kökeni: istemcinin bağlandığı Reverb adresiyle (`broadcasting.connections.reverb.options`)
     * aynı kaynaktan türetilir, böylece CSP ile istemci yapılandırması ayrışamaz. Gerçek zamanlı kapalıysa boştur.
     *
     * @return list<string>
     */
    private static function realtime(): array
    {
        if (! config('panel.realtime.enabled')) {
            return [];
        }

        $options = (array) config('broadcasting.connections.reverb.options');
        $host = (string) ($options['host'] ?? '');

        if ($host === '') {
            return [];
        }

        $scheme = ($options['scheme'] ?? 'https') === 'https' ? 'wss' : 'ws';

        return [sprintf('%s://%s:%d', $scheme, $host, (int) ($options['port'] ?? 443))];
    }

    /** Yerel geliştirmede Vite sıcak yenileme sunucusunun kökeni; `public/hot` yoksa ya da yerel değilse null. */
    private static function viteDevOrigin(): ?string
    {
        if (! app()->isLocal()) {
            return null;
        }

        $hotFile = Vite::hotFile();

        if (! is_file($hotFile)) {
            return null;
        }

        $parts = parse_url(trim((string) file_get_contents($hotFile)));

        if (! isset($parts['scheme'], $parts['host'])) {
            return null;
        }

        return $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');
    }
}
