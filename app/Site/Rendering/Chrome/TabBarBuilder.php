<?php

namespace App\Site\Rendering\Chrome;

use App\Site\Routing\SiteUrlPolicy;

/**
 * Telefon ve tablet alt sekme çubuğunun ögelerini panel menülerinden TÜRETİR; sabit sekme listesi yoktur:
 *  - Üst bar menüsünde ana sayfa yoksa ilk sekme olarak başa eklenir; menüde varsa kendi konumunda kalır (tekrarlanmaz).
 *  - Sonrasında üst bar menüsünün kök ögeleri panel sırasıyla gelir; çubuğa sığmayanlar tasarım sisteminin "Daha Fazla"
 *    sayfasına taşınır ve oraya `mobile_extra` menüsünün ögeleri eklenir.
 *  - Ikon panelde girilmişse o, yoksa hedef sayfa türünden türetilen ikon kullanılır.
 *  - Dar hücreye sığması için sistem sayfalarının kısa sekme adı `lang/{dil}/site_chrome.php` (`tab_labels`) içindedir;
 *    editörün alt bağlantısı olmayan bir ögeye verdiği özel ad aynen kalır.
 *  - Bağlantısız başlık ilk bağlantılı çocuğuna gider ama adı ve ikonu kendisinindir: başka sayfayı kendisiymiş gibi göstermez.
 *  - `active` (görsel vurgu) çubuk ve "Daha Fazla" birlikte en çok BİR ögededir; eşleşme kuralı üst bar ile ortaktır
 *    (`MenuMatch`). `current` yalnız etkin ögenin adresi geçerli sayfaysa.
 *
 * @phpstan-import-type Node from ChromeCatalog
 */
final class TabBarBuilder
{
    /** Sayfa türü => yedek ikon (Heroicons adı). Yalnız görsel ipucudur; metin içermez. */
    private const KIND_ICONS = [
        'home' => 'home',
        'pricing' => 'tag',
        'compare' => 'scale',
        'product_erp' => 'cube',
        'product_crm' => 'user-group',
        'modules_index' => 'squares-2x2',
        'blog_index' => 'newspaper',
        'contact' => 'envelope',
        'faq' => 'question-mark-circle',
        'about' => 'building-office',
        'privacy' => 'shield-check',
        'kvkk' => 'shield-check',
        'cookies' => 'shield-check',
        'terms' => 'document-text',
        'impressum' => 'document-text',
        'search' => 'magnifying-glass',
    ];

    private const FALLBACK_ICON = 'rectangle-stack';

    public function __construct(
        private readonly MenuMatch $match,
        private readonly SiteUrlPolicy $policy,
    ) {}

    /**
     * @param  list<Node>  $header  Üst bar menüsü düğümleri.
     * @param  list<Node>  $extra  `mobile_extra` menüsü düğümleri.
     * @return array{items: list<array{label: string, href: string, icon: string, active: bool, current: bool, external: bool}>, more: list<array{label: string, href: string, icon: string, active: bool, current: bool, external: bool}>, cells: int}
     */
    public function build(array $header, array $extra, string $locale, string $current): array
    {
        $home = $this->policy->path($locale);
        $items = [];
        $seen = [];

        foreach ($header as $node) {
            $entry = $this->entry($node, $locale, $current);

            if ($entry !== null && ! isset($seen[$entry['href']])) {
                $seen[$entry['href']] = true;
                $items[] = $entry;
            }
        }

        if (! isset($seen[$home])) {
            array_unshift($items, [
                'label' => __('site_chrome.tab_home', [], $locale), 'href' => $home, 'icon' => 'home',
                'external' => false, 'match' => $this->match->score($home, [], $locale, $current),
            ]);
            $seen[$home] = true;
        }

        $more = [];

        foreach ($extra as $node) {
            foreach ([$node, ...$node['children']] as $candidate) {
                $entry = $candidate['kind'] === 'link' ? $this->entry($candidate, $locale, $current, withChildren: false) : null;

                if ($entry !== null && ! isset($seen[$entry['href']])) {
                    $seen[$entry['href']] = true;
                    $more[] = $entry;
                }
            }
        }

        $active = $this->match->strongest(array_column([...$items, ...$more], 'match'));

        return [
            'items' => $this->mark($items, 0, $active, $current),
            'more' => $this->mark($more, count($items), $active, $current),
            'cells' => (int) config('site_chrome.tab_bar_cells'),
        ];
    }

    /**
     * Düğümden sekme ögesi. Adresi olmayan kök (bağlantısız başlık) ilk bağlantılı çocuğunun adresini kullanır.
     *
     * @param  Node  $node
     * @return array{label: string, href: string, icon: string, external: bool, match: array{0: int, 1: int, 2: int}|null}|null
     */
    private function entry(array $node, string $locale, string $current, bool $withChildren = true): ?array
    {
        $links = array_values(array_filter($withChildren ? $node['children'] : [], fn (array $child): bool => $child['kind'] === 'link' && $child['href'] !== null));
        $href = $node['href'] ?? ($links[0]['href'] ?? null);

        if ($href === null) {
            return null;
        }

        $kind = $node['href'] === null ? null : $node['page_kind'];

        return [
            'label' => $this->label($node, $kind, $links !== [], $locale),
            'href' => $href,
            'icon' => $node['icon'] ?? self::KIND_ICONS[$kind ?? ''] ?? self::FALLBACK_ICON,
            // Adres çocuktan geldiyse yeni sekme bilgisi de o çocuğa aittir.
            'external' => $node['href'] === null ? (bool) ($links[0]['new_tab'] ?? false) : $node['new_tab'],
            'match' => $this->match->score($node['href'], $withChildren ? $this->match->branches($node) : [], $locale, $current),
        ];
    }

    /**
     * @param  list<array{label: string, href: string, icon: string, external: bool, match: array{0: int, 1: int, 2: int}|null}>  $entries
     * @return list<array{label: string, href: string, icon: string, active: bool, current: bool, external: bool}>
     */
    private function mark(array $entries, int $offset, ?int $active, string $current): array
    {
        $marked = [];

        foreach ($entries as $index => $entry) {
            $isActive = $offset + $index === $active;

            $marked[] = [
                'label' => $entry['label'], 'href' => $entry['href'], 'icon' => $entry['icon'],
                'active' => $isActive, 'current' => $isActive && $this->match->isCurrent($entry['href'], $current),
                'external' => $entry['external'],
            ];
        }

        return $marked;
    }

    /** @param  Node  $node */
    private function label(array $node, ?string $kind, bool $hasLinks, string $locale): string
    {
        if ($kind === null || (! $hasLinks && ! $node['default_label'])) {
            return $node['label'];
        }

        $key = 'site_chrome.tab_labels.'.$kind;

        return trans()->has($key, $locale, false) ? (string) trans($key, [], $locale) : $node['label'];
    }
}
