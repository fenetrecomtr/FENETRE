<?php

namespace App\Site\Rendering\Chrome;

use App\Enums\Cms\MenuKey;
use App\Services\Accounts\AccountUrls;
use App\Site\Rendering\SiteContext;
use App\Site\Rendering\SiteLinks;
use App\Site\Rendering\SitePage;
use App\Site\Routing\SiteUrlGenerator;
use App\Site\Routing\SiteUrlPolicy;
use App\Site\Settings\SiteSettings;
use App\Site\Settings\SpeculationRules;
use App\Support\Seo\SiteIdentity;
use App\Support\Site\BrandContact;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * Sayfa kabuğunun (duyuru, üst bar, alt sekme çubuğu, alt bilgi, bantlar) ortak verisi. Marka adı, logo, menüler, çağrı
 * düğmesi, telif, iletişim ve sosyal bağlantılar panelden (genel/site/SEO ayarları, menüler) gelir; kodda sabit marka ya da
 * metin yoktur. Veritabanına dayanan kısım `ChromeCatalog` önbelleğinden okunur; bu sınıf yalnız geçerli sayfaya özgü
 * olanı (etkin öge, dil karşılıkları) ekler.
 *
 * `resources/views/site/chrome/*.blade.php` bu veriyi tasarım sistemi bileşenlerine basar.
 *
 * @phpstan-import-type Node from ChromeCatalog
 */
final class SiteChrome
{
    public function __construct(
        private readonly AccountUrls $accounts,
        private readonly SiteIdentity $identity,
        private readonly BrandContact $contact,
        private readonly SiteSettings $settings,
        private readonly ChromeCatalog $catalog,
        private readonly MenuBuilder $menus,
        private readonly TabBarBuilder $tabs,
        private readonly LanguageList $languages,
        private readonly AnnouncementBar $announcement,
        private readonly SearchSurfaces $search,
        private readonly SiteLinks $links,
        private readonly SiteUrlGenerator $urls,
        private readonly SiteUrlPolicy $policy,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(SiteContext $context, SitePage $page): array
    {
        $locale = $context->locale;
        $current = $this->policy->path($locale, $context->path);
        $catalog = $this->catalog->for($locale);
        $header = $this->menus->header($catalog['menus'][MenuKey::Header->value], $locale, $current);
        $extra = $this->menus->flat($catalog['menus'][MenuKey::MobileExtra->value], $current);
        $languages = $this->languages->build($page->alternates, $locale, $current, request());
        $logo = $this->logo();

        return [
            'locale' => $locale,
            'current' => $current,
            'brand' => ['name' => $this->identity->name(), 'logo' => $logo, 'home' => $this->policy->path($locale)],
            'announcement' => $this->announcement->for($locale),
            'header' => [
                'items' => $header['items'],
                'ctas' => $header['ctas'],
                // Mobil menü: üst bar menüsü + yalnız mobilde görünen ek bağlantılar.
                'mobileItems' => [...$header['items'], ...$this->mobileExtras($header['items'], $extra)],
                'cta' => $catalog['cta'],
                'customerArea' => $this->customerArea($locale),
                'search' => $this->searchHref($locale),
            ],
            'palette' => $this->search->palette($header['items'], $locale),
            'emptyLinks' => $this->search->emptyStateLinks($header['items']),
            'tabs' => $this->tabs->build($catalog['menus'][MenuKey::Header->value], $catalog['menus'][MenuKey::MobileExtra->value], $locale, $current),
            'languages' => $languages,
            'languageCookie' => (string) config('site_chrome.language_cookie'),
            'suggestions' => $context->preview ? [] : $this->languages->suggestions($languages, $locale, $context->path),
            'footer' => [
                'columns' => $this->footerColumns($catalog['menus'], $locale, $current),
                'legal' => [
                    ...$this->menus->flat($catalog['menus'][MenuKey::FooterLegal->value], $current),
                    // Onay bandı kipinde karar yeniden açılabilir (düğme JS'siz gizlidir).
                    ...($this->settings->consent_mode === 'banner' ? [['label' => __('site_chrome.consent.preferences', [], $locale), 'action' => 'consent']] : []),
                ],
                'social' => $this->social(),
                'description' => $this->identity->localized($this->settings->footer_text, $locale),
                'copyright' => $this->copyright($locale),
                'contact' => $this->contact(),
            ],
            'consent' => $this->settings->consent_mode === 'banner'
                ? ['cookie' => (string) config('site_chrome.consent_cookie'), 'policy' => $catalog['cookies']]
                : null,
            'install' => ['name' => $this->identity->name(), 'icon' => $logo],
            'speculation' => ! $context->preview && SpeculationRules::isActive($this->settings->speculation_rules) ? SpeculationRules::json($this->settings->speculation_rules) : null,
        ];
    }

    /**
     * Mobil panelin ek bağlantıları; üst bar menüsünde etkin bir kök varsa hiçbiri ikinci kez işaretlenmez.
     *
     * @param  list<array<string, mixed>>  $items  Üst bar menüsü ögeleri.
     * @param  list<array{label: string, href: string, external: bool, active: bool}>  $extra
     * @return list<array<string, mixed>>
     */
    private function mobileExtras(array $items, array $extra): array
    {
        $taken = array_any($items, fn (array $item): bool => $item['active']);

        return array_map(fn (array $entry): array => [...$entry, 'active' => ! $taken && $entry['active'], 'icon' => null, 'description' => ''], $extra);
    }

    /** Logo adresi: sitenin kendi dosyası kök göreli verilir (siteyi açan kökenden yüklenir); başka sunucudaki adres olduğu gibi kalır. */
    private function logo(): ?string
    {
        $logo = $this->identity->seo->organization_logo;

        return filled($logo) ? $this->identity->relativeUrl($this->identity->url($logo)) : null;
    }

    /**
     * Müşteri alanı / giriş bağlantısı (dış bağlantı kararı `x-ui.button external` ile tek kaynaktan verilir): panelde adres
     * verilmemiş ya da geçersizse yerel giriş ekranı.
     *
     * @return array{href: string, external: bool}
     */
    private function customerArea(string $locale): array
    {
        $link = $this->links->resolve($this->settings->customer_area_url, $locale);

        if ($link === null) {
            return ['href' => $this->accounts->path('login', $locale), 'external' => false];
        }

        return ['href' => $link->href, 'external' => $link->external || $link->newTab];
    }

    /** Arama sayfasının dildeki adresi; arama ucu kayıtlı değilse null (düğme basılmaz). */
    private function searchHref(string $locale): ?string
    {
        return Route::has('site.search') ? $this->urls->route('site.search', $locale) : null;
    }

    /**
     * Alt bilgi sütunları: ürün ve şirket menüleri; boş sütun basılmaz. Sütun başlıkları `site.chrome` çevirilerindendir.
     *
     * @param  array<string, list<Node>>  $menus
     * @return list<array{label: string, items: list<array<string, mixed>>}>
     */
    private function footerColumns(array $menus, string $locale, string $current): array
    {
        $columns = [];

        foreach ([MenuKey::FooterProduct, MenuKey::FooterCompany] as $key) {
            $items = $this->menus->flat($menus[$key->value], $current);

            if ($items !== []) {
                $columns[] = ['label' => __('site.chrome.'.$key->value, [], $locale), 'items' => $items];
            }
        }

        return $columns;
    }

    /**
     * Ayar değeri yalnız adres ya da (ikon seçildiyse) `{url, icon}` ikilisidir.
     *
     * @return list<array{label: string, href: string, icon: string|null}> Yalnız `http(s)` profil adresleri.
     */
    private function social(): array
    {
        $social = [];

        foreach ($this->settings->social_links as $network => $value) {
            $url = is_array($value) ? ($value['url'] ?? '') : $value;
            $icon = is_array($value) && preg_match('/^heroicon-o-([a-z0-9-]+)$/', (string) ($value['icon'] ?? ''), $match) === 1 ? $match[1] : null;

            if (preg_match('#^https?://#i', (string) $url) === 1) {
                $name = (string) (config('site_chrome.social_networks.'.Str::lower((string) $network)) ?? Str::headline((string) $network));
                $social[] = ['label' => $name, 'href' => (string) $url, 'icon' => $icon];
            }
        }

        return $social;
    }

    /**
     * Alt bilgi iletişim bilgileri: iletişim sayfasıyla aynı kaynak (`BrandContact`), geçersiz ya da boş olan basılmaz.
     *
     * @return array{phone: string|null, phone_href: string|null, email: string|null, address: string|null}
     */
    private function contact(): array
    {
        $channels = $this->contact->channels();

        return [
            'phone' => $channels['phone']['display'] ?? null,
            'phone_href' => $channels['phone']['href'] ?? null,
            'email' => $channels['email']['address'] ?? null,
            'address' => $channels['address'],
        ];
    }

    private function copyright(string $locale): string
    {
        $text = $this->identity->localized($this->settings->copyright_text, $locale);
        $replacements = ['%year%' => (string) now()->year, '%site_name%' => $this->identity->name()];

        return $text === ''
            ? __('site.chrome.copyright_default', ['year' => $replacements['%year%'], 'site' => $replacements['%site_name%']], $locale)
            : strtr($text, $replacements);
    }
}
