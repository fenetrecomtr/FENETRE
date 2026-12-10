<?php

namespace App\Site\Pwa;

use App\Settings\PwaSettings;
use App\Site\Routing\SiteUrlPolicy;
use App\Support\DesignSystem\FontFiles;
use App\Support\Panel\PanelPath;
use App\Support\Pwa\BuildFingerprint;
use App\Support\Pwa\PwaSurface;
use App\Support\Pwa\SiteThemeColor;

/**
 * Genel sitenin hizmet işçisi betiğini üretir: yapı kimliği ve yapılandırma başa eklenir, gövde `resources/pwa/site-sw.js`'tir.
 * Yönetim paneli işçisinden ayrıdır; panelin kuralları (yalnız ağ, HTML saklanmaz) değişmez. Site işçisi yalnız herkese açık,
 * çerezsiz sayfaları saklar (kurallar betiğin başlığında).
 *
 * Yol desenleri URL şemasını (`SiteUrlPolicy`) izler: ana dilin sayfaları öneksizdir (`/iletisim/`), diğer diller önekli
 * (`/en/contact/`). Öneksiz her yol sayfa adayıdır; dosya benzeri yollar (noktalı) ve ayrılmış uçlar (`config/site.php`
 * `reserved_segments`: panel, API, Livewire, ödeme, destek, durum...) hariçtir, arama ve form uçları ağdan okunur. Dışlanan
 * gezinmeler saklanmaz; yalnız ağ yokken çevrimdışı sayfa gösterilir.
 */
final class SiteServiceWorker
{
    /** Saklanan son ziyaret edilen sayfa sayısı. */
    private const MAX_PAGES = 30;

    /** Saklanan sayfanın geçerlilik süresi (saniye): 7 gün. */
    private const PAGE_TTL_SECONDS = 604_800;

    /** Ağın yanıt vermesi için beklenen süre (ms); aşılırsa saklanan kopya kullanılır. */
    private const NETWORK_TIMEOUT_MS = 3_000;

    /** Saklanan görsel sayısı (eskiyi ver, arkada yenile). */
    private const MAX_IMAGES = 60;

    /** Form uçlarının yol parçası (`routes/site/forms.php`); arama ucununki `config('site.segments.search')`'tür. */
    private const FORMS_SEGMENT = 'forms';

    /** Sayfa önbelleğinde anahtara girmeyen (sayfayı değiştirmeyen) sorgu anahtarları; `utm_*` her zaman yok sayılır. */
    private const IGNORED_QUERY = ['source'];

    /** Özetli statik dosya önekleri (içerik adında): önbellek öncelikli. */
    private const ASSET_PREFIXES = ['/build/', '/fonts/', '/pwa/icons/'];

    /** Önbelleğe alınabilen görsel önekleri (medya kütüphanesi ve ikonlar). */
    private const IMAGE_PREFIXES = ['/storage/'];

    /** Çevrimdışı sayfanın dayandığı sabit dosyalar: stil, dil seçici betik ve Geist ağırlıkları. */
    private const SHELL_FILES = [
        '/errors/errors.css',
        '/errors/errors.js',
        ...FontFiles::ALL,
    ];

    public function __construct(
        private readonly PwaSettings $settings,
        private readonly BuildFingerprint $fingerprint,
        private readonly SiteUrlPolicy $policy,
        private readonly SiteThemeColor $themeColor,
    ) {}

    /** Site uygulaması kapalıysa false: eski kurulumları temizleyen betik panelin denetleyicisinden gelir. */
    public function enabled(): bool
    {
        return PwaSurface::Site->isEnabled($this->settings);
    }

    /** Betiğin tamamı (değişmez başlık + işçi gövdesi). */
    public function script(): string
    {
        $config = json_encode($this->config(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return "const PWA_BUILD = '{$this->buildId()}';\n"
            ."const PWA_CONFIG = {$config};\n\n"
            .file_get_contents(resource_path('pwa/site-sw.js'));
    }

    /**
     * İşçinin yapı kimliği: ortak parmak izi (derleme + ayarlar + ikonlar), site tema rengi ve kabuk dosyalarının içeriği.
     * Çevrimdışı sayfanın rengi, stili ya da betiği değişince kimlik değişir, tarayıcı yeni işçiyi kurar ve kabuk önbelleği yenilenir.
     */
    private function buildId(): string
    {
        $shell = array_map(fn (string $path): string => (string) (@md5_file(public_path($path)) ?: ''), self::SHELL_FILES);

        return substr(sha1(implode('|', [$this->fingerprint->buildId(), $this->themeColor->resolve(), ...$shell])), 0, 16);
    }

    /** @return array<string, mixed> */
    private function config(): array
    {
        $version = $this->fingerprint->iconVersion();
        $icons = array_map(
            fn (string $name): string => route('pwa.icon', ['version' => $version, 'name' => $name], false),
            ['icon-192.png', 'favicon-32.png'],
        );

        return [
            'surface' => PwaSurface::Site->value,
            'scope' => PwaSurface::Site->scope(),
            'cachePrefix' => config('pwa.cache_prefix'),
            'offlineUrl' => route('pwa.site.offline', [], false),
            'precache' => [...self::SHELL_FILES, ...$icons],
            'assetPrefixes' => self::ASSET_PREFIXES,
            'imagePrefixes' => self::IMAGE_PREFIXES,
            'pagePattern' => $this->pagePattern(),
            'dynamicPattern' => $this->dynamicPattern(),
            'ignoredQuery' => self::IGNORED_QUERY,
            'maxPages' => self::MAX_PAGES,
            'pageTtlSeconds' => self::PAGE_TTL_SECONDS,
            'networkTimeoutMs' => self::NETWORK_TIMEOUT_MS,
            'maxAssets' => config('pwa.max_static_entries'),
            'maxImages' => self::MAX_IMAGES,
        ];
    }

    /**
     * Sayfa adayı yollar: noktasız (dosya benzeri değil) ve ilk parçası ayrılmış bir uç olmayan her yol. Dil önekleri
     * (`/en/...`) ayrılmış değildir; ana dilin yolları öneksiz olduğundan o da sayfa adayıdır.
     */
    private function pagePattern(): string
    {
        // Noktalı ayrılmış adlar (`sw.js`, `sitemap.xml`) zaten noktasızlık kuralıyla dışarıdadır.
        $reserved = array_filter(PanelPath::sharedSegments(), fn (string $segment): bool => ! str_contains($segment, '.'));

        return '^/(?!(?:'.$this->alternation($reserved).')(?:/|$))[^.]*$';
    }

    /** Her zaman ağdan okunan dinamik uçlar: arama, formlar ve hesap ekranları; ana dilde öneksiz, diğerlerinde önekli. */
    private function dynamicPattern(): string
    {
        $segments = $this->alternation([(string) config('site.segments.search'), self::FORMS_SEGMENT, ...$this->accountSegments()]);
        $prefixes = $this->policy->prefixedLocales();
        $locale = $prefixes === [] ? '' : '(?:/(?:'.$this->alternation($prefixes).'))?';

        return '^'.$locale.'/(?:'.$segments.')(?:/|$)';
    }

    /** @return list<string> Hesap ekranlarının her dildeki adres parçaları. */
    private function accountSegments(): array
    {
        return array_values(array_unique(array_merge(...array_values(array_map('array_values', (array) config('accounts.slugs'))))));
    }

    /**
     * Düzenli ifade seçeneği listesi: her öğe kaçışlanır.
     *
     * @param  iterable<string>  $values
     */
    private function alternation(iterable $values): string
    {
        $escaped = [];

        foreach ($values as $value) {
            $escaped[] = preg_quote($value, '/');
        }

        return implode('|', $escaped);
    }
}
