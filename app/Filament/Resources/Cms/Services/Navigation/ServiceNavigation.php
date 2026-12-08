<?php

namespace App\Filament\Resources\Cms\Services\Navigation;

use App\Enums\Cms\PageKind;
use App\Filament\Resources\Cms\Services\ServiceResource;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Support\Seo\SeoEpoch;
use Filament\Navigation\NavigationItem;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Cache;

/**
 * Hizmet ağacını "Hizmetlerimiz" menü grubuna taşır: ana çatı sayfa bir öğe, alt çatı sayfalar birer öğe, onların
 * alt sayfaları da o öğenin alt öğesi olur (Filament kenar çubuğu en çok iki seviye çizer; ana çatı ayrı öğedir).
 *
 * @phpstan-type Node array{public_id: string, title: string, children: list<array{public_id: string, title: string, children: list<mixed>}>}
 */
final class ServiceNavigation
{
    /**
     * @return list<NavigationItem>
     */
    public static function items(): array
    {
        $items = [];
        $sort = 1;

        foreach (self::tree() as $root) {
            $items[] = self::item($root)->icon(Heroicon::OutlinedRectangleStack)->sort($sort++);

            foreach ($root['children'] as $branch) {
                $items[] = self::item($branch)
                    ->icon(Heroicon::OutlinedFolder)
                    ->sort($sort++)
                    ->childItems(array_map(
                        fn (array $leaf, int $index): NavigationItem => self::item($leaf)->sort($index + 1),
                        $branch['children'],
                        array_keys($branch['children']),
                    ));
            }
        }

        return $items;
    }

    /** @param  array{public_id: string, title: string}  $node */
    private static function item(array $node): NavigationItem
    {
        $url = ServiceResource::getUrl('edit', ['record' => $node['public_id']]);

        return NavigationItem::make($node['title'])
            ->group(__('navigation.services'))
            ->url($url)
            ->isActiveWhen(fn (): bool => request()->url() === $url);
    }

    /**
     * Ağaç, SEO sayacıyla anahtarlı önbellekte durur: sayfa başlığı/ağacı değişince sayaç artar, eski ağaç kendiliğinden ölür.
     *
     * @return list<Node>
     */
    private static function tree(): array
    {
        return Cache::remember(
            'panel.service-tree.'.app()->getLocale().'.'.SeoEpoch::current(),
            now()->addMinutes(10),
            fn (): array => Page::query()
                ->where('kind', PageKind::Service->value)
                ->whereNull('parent_id')
                ->with('translations:id,page_id,locale,title')
                ->orderBy('sort_order')->orderBy('id')
                ->get()
                ->map(fn (Page $root): array => self::node($root, 1))
                ->all(),
        );
    }

    /** @return Node */
    private static function node(Page $page, int $depth): array
    {
        $children = $depth >= (int) config('site.max_page_depth')
            ? []
            : $page->children()->where('kind', PageKind::Service->value)->with('translations:id,page_id,locale,title')->get()
                ->map(fn (Page $child): array => self::node($child, $depth + 1))
                ->all();

        return ['public_id' => $page->public_id, 'title' => self::titleOf($page), 'children' => $children];
    }

    /** Panel dilindeki başlık; yoksa varsayılan dil, yoksa ilk bulunan. */
    private static function titleOf(Page $page): string
    {
        $rows = $page->translations->keyBy('locale');
        $row = $rows->get(app()->getLocale()) ?? $rows->get(config('locales.default')) ?? $rows->first();

        return $row instanceof PageTranslation ? $row->title : '#'.$page->getKey();
    }
}
