<?php

namespace App\Site\Rendering\Chrome;

use App\Enums\Cms\MenuItemType;
use App\Enums\Cms\MenuKey;
use App\Enums\Cms\PageKind;
use App\Models\Cms\Menu;
use App\Models\Cms\MenuItem;
use App\Site\Rendering\SiteLinks;
use App\Site\Routing\SiteUrlGenerator;
use App\Site\Routing\SiteUrlPolicy;
use App\Site\Settings\SiteSettings;
use App\Support\Seo\SeoEpoch;
use App\Support\Seo\SiteIdentity;
use Illuminate\Routing\Exceptions\UrlGenerationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

/**
 * Sayfa kabuğunun veritabanına dayanan, geçerli sayfadan BAĞIMSIZ verisi: çözülmüş menüler, üst bar çağrı düğmesi ve
 * çerez politikası adresi. Dil başına bir kez çözülür ve `SeoEpoch` sayacıyla anahtarlanan önbellekte durur; menü, sayfa,
 * ayar ya da çeviri değişince sayaç artar ve eski girdi erişilemez kalır. Böylece sıcak istekte kabuk için tek bir
 * önbellek okuması yapılır, soğukta sorgu sayısı menü ögesi sayısından bağımsızdır (hedefler `ChromeTargets` ile toplu çözülür).
 *
 * Etkin öge işareti geçerli yola bağlı olduğu için burada tutulmaz; `MenuBuilder` bunu bellekte uygular.
 *
 * @phpstan-type Leaf array{kind: 'link'|'label', label: string, href: string|null, new_tab: bool, icon: string|null, image: string|null, description: string, cta: bool, page_kind: string|null, default_label: bool, children: array{}}
 * @phpstan-type Node array{kind: 'link'|'label', label: string, href: string|null, new_tab: bool, icon: string|null, image: string|null, description: string, cta: bool, page_kind: string|null, default_label: bool, children: list<Leaf>}
 * @phpstan-type Catalog array{menus: array<string, list<Node>>, cta: array{label: string, href: string}|null, cookies: string|null}
 */
final class ChromeCatalog
{
    /** Menü boşken kullanılan varsayılan sayfa türleri (panelde menü doldurulana kadar site gezilebilir olsun). */
    private const DEFAULTS = [
        'header' => [PageKind::ProductErp, PageKind::ProductCrm, PageKind::ModulesIndex, PageKind::Pricing, PageKind::BlogIndex, PageKind::Contact],
        'footer_product' => [PageKind::ProductErp, PageKind::ProductCrm, PageKind::ModulesIndex, PageKind::Pricing, PageKind::Compare],
        'footer_company' => [PageKind::About, PageKind::BlogIndex, PageKind::Faq, PageKind::Contact],
        'footer_legal' => [PageKind::Privacy, PageKind::Terms, PageKind::Cookies, PageKind::Kvkk, PageKind::Impressum],
    ];

    /** @var array<string, Catalog> İstek içi bellek: aynı dil için ikinci önbellek okuması yapılmaz. */
    private array $memo = [];

    public function __construct(
        private readonly SiteSettings $settings,
        private readonly SiteIdentity $identity,
        private readonly SiteLinks $links,
        private readonly SiteUrlGenerator $urls,
        private readonly SiteUrlPolicy $policy,
    ) {}

    /** @return Catalog */
    public function for(string $locale): array
    {
        return $this->memo[$locale] ??= Cache::remember(
            'site:chrome:v3:'.SeoEpoch::current().':'.$locale,
            (int) config('site_chrome.menu_cache_ttl'),
            fn (): array => $this->build($locale),
        );
    }

    /** @return Catalog */
    private function build(string $locale): array
    {
        $menus = Menu::query()
            ->with(['items' => fn ($query) => $query->where('is_active', true)->orderBy('sort_order')->with('media')])
            ->get()
            ->keyBy(fn (Menu $menu): string => (string) $menu->getRawOriginal('key'));

        $ctaKind = PageKind::tryFrom(trim((string) ($this->settings->header_cta['target'] ?? '')));
        $kinds = [PageKind::Cookies, ...($ctaKind === null ? [] : [$ctaKind]), ...array_merge(...array_values(self::DEFAULTS))];

        $items = $menus->flatMap(fn (Menu $menu) => $menu->items);
        $targets = ChromeTargets::load(
            $locale,
            $this->targetIds($items, MenuItemType::Page),
            $kinds,
            $this->targetIds($items, MenuItemType::CatalogProfile),
            $this->policy,
        );

        $resolved = [];

        foreach (MenuKey::cases() as $key) {
            $menu = $menus->get($key->value);
            $nodes = $menu === null ? [] : $this->fromMenu($menu, $locale, $targets);

            $resolved[$key->value] = $nodes !== [] ? $nodes : $this->fromDefaults($key, $targets);
        }

        return [
            'menus' => $resolved,
            'cta' => $this->cta($locale, $ctaKind, $targets),
            'cookies' => $targets->pageOfKind(PageKind::Cookies)['path'] ?? null,
        ];
    }

    /**
     * @param  Collection<int, MenuItem>  $items
     * @return list<int>
     */
    private function targetIds($items, MenuItemType $type): array
    {
        return array_values($items->where('type', $type)->pluck('target_id')->filter()->map(fn ($id): int => (int) $id)->unique()->all());
    }

    /** @return list<Node> */
    private function fromMenu(Menu $menu, string $locale, ChromeTargets $targets): array
    {
        $children = $menu->items->whereNotNull('parent_id')->groupBy('parent_id');
        $built = [];

        foreach ($menu->items->whereNull('parent_id') as $root) {
            $node = $this->node($root, $locale, $targets);

            if ($node === null) {
                continue;
            }

            $node['children'] = array_values(array_filter(array_map(
                fn (MenuItem $child): ?array => $this->node($child, $locale, $targets),
                $children->get($root->getKey(), collect())->all(),
            )));

            // Kökün hedefi yayından kalktıysa ve bağlantılı çocuğu da yoksa hiçbir yere götürmez: menüden düşer.
            $hasLinkChild = array_any($node['children'], fn (array $child): bool => $child['kind'] === 'link');

            if ($node['href'] === null && ! $hasLinkChild) {
                continue;
            }

            $built[] = $node;
        }

        return $built;
    }

    /**
     * Bir menü öğesini çocuksuz düğüme çevirir; çocuklar çağıran tarafından eklenir. Hedefi yayımda olmayan bağlantı öğesi ve etiketsiz öğe null döner.
     *
     * @return Leaf|null
     */
    private function node(MenuItem $item, string $locale, ChromeTargets $targets): ?array
    {
        $type = $item->type;
        $target = match ($type) {
            MenuItemType::Page => $targets->page((int) $item->target_id),
            MenuItemType::CatalogProfile => $targets->profile((int) $item->target_id),
            default => null,
        };

        $href = match ($type) {
            MenuItemType::Page, MenuItemType::CatalogProfile => $target['path'] ?? null,
            MenuItemType::Route => $this->routeHref((string) $item->url, $locale),
            MenuItemType::Url => (string) $item->url,
            MenuItemType::Label => null,
        };

        $custom = trim((string) $item->getTranslation('label', $locale, false));
        $label = $custom ?: (string) ($target['title'] ?? '');
        $link = $href === null ? null : $this->links->resolve($href, $locale, $item->open_new_tab);

        if ($label === '' || ($type !== MenuItemType::Label && $link === null)) {
            return null;
        }

        return [
            'kind' => $type === MenuItemType::Label ? 'label' : 'link',
            'label' => $label,
            'href' => $link?->href,
            'new_tab' => $item->open_new_tab,
            'icon' => $this->iconName($item->icon),
            'image' => $this->imagePath($item),
            'description' => trim((string) $item->getTranslation('description', $locale, false)),
            'cta' => $item->is_cta,
            'page_kind' => $target['kind'] ?? null,
            // Etiket hedef sayfanın adıysa alt sekme çubuğu türe göre kısa adı kullanabilir.
            'default_label' => $custom === '' || $custom === ($target['title'] ?? null),
            'children' => [],
        ];
    }

    /** Rota adı kayıtlıysa dildeki site yolu; değilse (ya da zorunlu parametre istiyorsa) null: öge menüde gösterilmez. */
    private function routeHref(string $name, string $locale): ?string
    {
        if (! Route::has($name)) {
            return null;
        }

        try {
            return $this->urls->route($name, $locale);
        } catch (UrlGenerationException) {
            return null;
        }
    }

    /** Öne çıkan kart görselinin site yolu (alan adı içermez; kurulum alan adından bağımsız kalır); görsel yoksa null. */
    private function imagePath(MenuItem $item): ?string
    {
        $media = $item->getFirstMedia(MenuItem::MEDIA_COLLECTION);

        return $media === null || ! str_starts_with((string) $media->mime_type, 'image/')
            ? null
            : (parse_url($media->getUrl(), PHP_URL_PATH) ?: null);
    }

    /** Panel `heroicon-o-ad` biçiminde saklar; bileşen yalnız adı ister. */
    private function iconName(?string $icon): ?string
    {
        return filled($icon) ? (string) preg_replace('/^heroicon-[osmc]-/', '', $icon) : null;
    }

    /**
     * Panel menüsü boşken yayımdaki sistem sayfalarından türetilen öğeler; metin sayfa başlığındadır.
     *
     * @return list<Node>
     */
    private function fromDefaults(MenuKey $key, ChromeTargets $targets): array
    {
        $built = [];

        foreach (self::DEFAULTS[$key->value] ?? [] as $kind) {
            $page = $targets->pageOfKind($kind);

            if ($page !== null) {
                $built[] = [
                    'kind' => 'link', 'label' => $page['title'], 'href' => $page['path'], 'new_tab' => false, 'icon' => null, 'image' => null,
                    'description' => '', 'cta' => false, 'page_kind' => $page['kind'], 'default_label' => true, 'children' => [],
                ];
            }
        }

        return $built;
    }

    /**
     * Üst bardaki birincil çağrı düğmesi. Hedef bir sistem sayfası türü (`contact`) ya da güvenli bir adres olabilir;
     * yayımda olmayan sayfa hedefinde düğme basılmaz.
     *
     * @return array{label: string, href: string}|null
     */
    private function cta(string $locale, ?PageKind $kind, ChromeTargets $targets): ?array
    {
        $cta = $this->settings->header_cta;
        $label = $this->identity->localized($cta['label'], $locale);
        $target = trim((string) ($cta['target'] ?? ''));

        if ($label === '' || $target === '') {
            return null;
        }

        $href = $kind === null ? $this->links->href($target, $locale) : ($targets->pageOfKind($kind)['path'] ?? null);

        return $href === null ? null : ['label' => $label, 'href' => $href];
    }
}
