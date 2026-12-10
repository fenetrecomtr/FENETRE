<?php

namespace App\Site\Rendering\Chrome;

use Closure;

/**
 * Çözülmüş menü düğümlerini (`ChromeCatalog`) tasarım sistemi bileşenlerinin beklediği şekle çevirir ve geçerli yola göre
 * etkin ögeyi işaretler. Saf bellek işlemidir; veritabanına dokunmaz.
 *
 * Üst bar kuralları (panelde menü ögesi ekleme yardım metniyle aynıdır):
 *  - Çocuğu olmayan öge düz bağlantıdır.
 *  - Çocuklar arasında `label` (bağlantısız başlık) türünde öge yoksa küçük açılır menüdür (`children`).
 *  - `label` çocuk varsa geniş (mega) menüdür (`groups`): her başlık bir grup açar, kendinden sonraki çocuklar o gruba girer;
 *    ilk başlıktan önceki çocuklar başlıksız ilk gruba girer. `is_cta` işaretli çocuklar gruplara değil alt şeride (`links`)
 *    gider; kökün adresi varsa şeride "Tümünü Gör" eklenir.
 *  - En çok iki seviye vardır; `description` ve `icon` çocuklarda ve gruplarda aynen taşınır.
 *  - En çok bir kök etkindir (`MenuMatch`). `active` kökte "geçerli bölüm", bağlantıda "geçerli sayfa" demektir: etkin kökün
 *    içinde yalnız ilk tam adres bağlantısı işaretlenir; alt şerit (çağrı, "Tümünü Gör") hiç işaretlenmez.
 *
 * @phpstan-import-type Node from ChromeCatalog
 */
final class MenuBuilder
{
    public function __construct(private readonly MenuMatch $match) {}

    /**
     * Üst bar menüsü: ana gezinti ögeleri ile çağrı düğmesi olarak işaretlenmiş kök ögeler ayrı döner.
     *
     * @param  list<Node>  $nodes
     * @return array{items: list<array<string, mixed>>, ctas: list<array<string, mixed>>}
     */
    public function header(array $nodes, string $locale, string $current): array
    {
        $menu = [];
        $ctas = [];

        foreach ($nodes as $node) {
            // Çağrı düğmesi işaretli, çocuksuz kök öge menü satırı değil düğmedir.
            if ($node['cta'] && $node['children'] === []) {
                $ctas[] = $this->link($node);

                continue;
            }

            $menu[] = $node;
        }

        $winner = $this->match->strongest(array_map(
            fn (array $node): ?array => $this->match->score($node['href'], $this->match->branches($node), $locale, $current),
            $menu,
        ));
        $items = [];

        foreach ($menu as $index => $node) {
            $item = $this->root($node, $locale, $index === $winner ? $current : null);

            if ($item !== null) {
                $items[] = $item;
            }
        }

        return ['items' => $items, 'ctas' => $ctas];
    }

    /**
     * Alt bilgi sütunu ve yasal şerit için düz liste: bağlantılı kök ögeler ve çocukları sırayla; bağlantısız başlıklar atlanır.
     *
     * @param  list<Node>  $nodes
     * @return list<array{label: string, href: string, external: bool, active: bool}>
     */
    public function flat(array $nodes, string $current): array
    {
        $entries = [];

        foreach ($nodes as $node) {
            foreach ([$node, ...$node['children']] as $candidate) {
                if ($candidate['kind'] === 'link' && $candidate['href'] !== null) {
                    $entries[] = [
                        'label' => $candidate['label'], 'href' => $candidate['href'],
                        'external' => $candidate['new_tab'], 'active' => $this->match->isCurrent($candidate['href'], $current),
                    ];
                }
            }
        }

        return $entries;
    }

    /**
     * @param  Node  $node
     * @param  string|null  $current  Yalnız etkin kökte geçerli yol; diğer köklerde null (hiçbir şey işaretlenmez).
     * @return array<string, mixed>|null
     */
    private function root(array $node, string $locale, ?string $current): ?array
    {
        $children = array_values(array_filter($node['children'], fn (array $child): bool => $child['kind'] === 'link'));
        $hasHeadings = array_any($node['children'], fn (array $child): bool => $child['kind'] === 'label');
        $active = $current !== null;

        if ($children === []) {
            // Düz bağlantıda işaret "geçerli sayfa" demektir: üst yol eşleşmesi bağlantıyı işaretlemez.
            return $node['href'] === null ? null : $this->link($node, $this->match->isCurrent($node['href'], (string) $current));
        }

        $marked = false;
        $page = function (array $child) use ($current, &$marked): array {
            $here = ! $marked && $current !== null && $this->match->isCurrent($child['href'], $current);
            $marked = $marked || $here;

            return $this->link($child, $here);
        };

        $groups = $hasHeadings ? $this->groups($node['children'], $page) : [];

        if ($groups !== []) {
            $links = [];

            foreach ($children as $child) {
                if ($child['cta']) {
                    $links[] = $this->link($child);
                }
            }

            if ($node['href'] !== null) {
                $links[] = ['label' => __('ds_navigation.view_all', [], $locale), 'href' => $node['href'], 'icon' => null, 'image' => null, 'external' => false, 'active' => false];
            }

            return [...$this->link($node, $active), 'groups' => $groups, 'links' => $links];
        }

        // Küçük menü: kökün kendi adresi varsa ilk satırdır; yoksa kök yalnız açılır başlıktır (mobilde de erişilebilir kalır).
        $entries = array_map($page, $node['href'] === null ? $children : [$node, ...$children]);

        return [...$this->link($node, $active), 'children' => $entries];
    }

    /**
     * Çocukları başlıklara göre gruplar; boş grup atlanır, alt şeride giden CTA çocuklar gruba girmez.
     *
     * @param  list<Node>  $children
     * @param  Closure(Node): array<string, mixed>  $link
     * @return list<array{label: string, href: null, items: list<array<string, mixed>>}>
     */
    private function groups(array $children, Closure $link): array
    {
        $groups = [];
        $open = ['label' => '', 'href' => null, 'items' => []];

        foreach ($children as $child) {
            if ($child['kind'] === 'label') {
                $groups[] = $open;
                $open = ['label' => $child['label'], 'href' => null, 'items' => []];

                continue;
            }

            if (! $child['cta']) {
                $open['items'][] = $link($child);
            }
        }

        $groups[] = $open;

        return array_values(array_filter($groups, fn (array $group): bool => $group['items'] !== []));
    }

    /**
     * @param  Node  $node
     * @return array{label: string, href: string|null, active: bool, external: bool, icon: string|null, image: string|null, description: string}
     */
    private function link(array $node, bool $active = false): array
    {
        return [
            'label' => $node['label'],
            'href' => $node['href'],
            'active' => $active,
            'external' => $node['new_tab'],
            'icon' => $node['icon'],
            'image' => $node['image'],
            'description' => $node['description'],
        ];
    }
}
