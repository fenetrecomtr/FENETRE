<?php

namespace App\Site\Publishing;

use App\Enums\Cms\MenuItemType;
use App\Enums\Cms\MenuKey;
use App\Enums\Cms\PageKind;
use App\Enums\Cms\PublishStatus;
use App\Models\Cms\Menu;
use App\Models\Cms\MenuItem;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use Illuminate\Support\Facades\DB;

/**
 * Boş üst menü için başlangıç ağacı: kurumsal, hizmetler (geniş menü), ERP/CRM, blog, referanslar, projeler,
 * iletişim. Dolu menüye ASLA dokunmaz; yeniden çalıştırmak güvenlidir. Metinler `lang/{dil}/site_chrome.php` (`starter`)
 * ve sayfa başlıklarındandır; hedefi yayımda olmayan öge sitede görünmez, sayfa yayımlanınca kendiliğinden görünür.
 * Referans ve proje sayfaları boş TASLAK olarak açılır: içerik üretilmez.
 */
final class StarterMenu
{
    /** Menü öğelerinin boş bırakılan etiketi hedef sayfanın başlığıdır. */
    private const PAGE_TITLE = null;

    /** Üst menüde hiç öge yok mu? (Pasif ögeler de doluluk sayılır.) */
    public function isNeeded(): bool
    {
        $menu = Menu::query()->where('key', MenuKey::Header->value)->first();

        return $menu === null || ! $menu->items()->exists();
    }

    /** Ağacı kurar; menü doluysa hiçbir şey yapmaz. Eklenen öge sayısını döndürür. */
    public function install(): int
    {
        return DB::transaction(function (): int {
            $menu = Menu::query()->where('key', MenuKey::Header->value)->lockForUpdate()->first();

            if ($menu === null || $menu->items()->exists()) {
                return 0;
            }

            $position = 0;

            foreach ($this->tree() as $root) {
                $parent = $this->create($menu, null, $root, $position);

                if ($parent === null) {
                    continue;
                }

                $childPosition = 0;

                foreach ($root['children'] ?? [] as $child) {
                    $this->create($menu, $parent, $child, $childPosition);
                }
            }

            return $menu->items()->count();
        });
    }

    /**
     * @return list<array{page?: PageKind|string, label: string|null, cta?: bool, children?: list<array{page?: PageKind|string, label: string|null, cta?: bool}>}>
     */
    private function tree(): array
    {
        return [
            ['page' => PageKind::About, 'label' => 'company', 'children' => [
                ['page' => PageKind::About, 'label' => self::PAGE_TITLE],
                ['page' => PageKind::Faq, 'label' => self::PAGE_TITLE],
            ]],
            ['page' => PageKind::ModulesIndex, 'label' => 'services', 'children' => [
                ['label' => 'products'],
                ['page' => PageKind::ModulesIndex, 'label' => self::PAGE_TITLE],
                ['page' => PageKind::ProductErp, 'label' => 'erp'],
                ['page' => PageKind::ProductCrm, 'label' => 'crm'],
                ['label' => 'plans'],
                ['page' => PageKind::Pricing, 'label' => self::PAGE_TITLE],
                ['page' => PageKind::Compare, 'label' => self::PAGE_TITLE],
                ['page' => PageKind::Contact, 'label' => 'talk', 'cta' => true],
            ]],
            ['label' => 'erp_crm', 'children' => [
                ['page' => PageKind::ProductErp, 'label' => 'erp'],
                ['page' => PageKind::ProductCrm, 'label' => 'crm'],
            ]],
            ['page' => PageKind::BlogIndex, 'label' => 'blog'],
            ['page' => 'references', 'label' => 'references'],
            ['page' => 'projects', 'label' => 'projects'],
            ['page' => PageKind::Contact, 'label' => 'contact'],
        ];
    }

    /**
     * Bir ögeyi ekler; hedef sayfası bulunamayan (kurulmamış ya da silinmiş) öge atlanır.
     *
     * @param  array{page?: PageKind|string, label: string|null, cta?: bool}  $definition
     */
    private function create(Menu $menu, ?MenuItem $parent, array $definition, int &$position): ?MenuItem
    {
        $target = $definition['page'] ?? null;
        $page = match (true) {
            $target === null => null,
            $target instanceof PageKind => Page::query()->where('key', $target->value)->first(),
            default => $this->draftPage($target),
        };

        if ($target !== null && $page === null) {
            return null;
        }

        return MenuItem::query()->create([
            'menu_id' => $menu->getKey(),
            'parent_id' => $parent?->getKey(),
            'sort_order' => $position++,
            'type' => $page === null ? MenuItemType::Label : MenuItemType::Page,
            'target_id' => $page?->getKey(),
            'label' => $definition['label'] === null ? [] : $this->translated('starter.'.$definition['label']),
            'is_cta' => $definition['cta'] ?? false,
        ]);
    }

    /** Serbest taslak sayfa (referanslar, projeler): kaynak dildeki adresiyle bulunur, yoksa her dilde boş taslak açılır. */
    private function draftPage(string $name): ?Page
    {
        $source = (string) config('locales.source');
        $existing = PageTranslation::query()
            ->where('locale', $source)
            ->where('slug', trans('site_chrome.starter_pages.'.$name.'.slug', [], $source))
            ->first();

        if ($existing !== null) {
            return Page::query()->whereKey($existing->getAttribute('page_id'))->first();
        }

        $page = Page::query()->create(['kind' => PageKind::Standard]);

        foreach (array_keys((array) config('locales.supported')) as $locale) {
            $page->translations()->create([
                'locale' => $locale,
                'title' => trans('site_chrome.starter_pages.'.$name.'.title', [], $locale),
                'slug' => trans('site_chrome.starter_pages.'.$name.'.slug', [], $locale),
                'blocks' => [],
                'status' => PublishStatus::Draft,
            ]);
        }

        return $page;
    }

    /** @return array<string, string> Dil => metin. */
    private function translated(string $key): array
    {
        $texts = [];

        foreach (array_keys((array) config('locales.supported')) as $locale) {
            $texts[(string) $locale] = (string) trans('site_chrome.'.$key, [], (string) $locale);
        }

        return $texts;
    }
}
