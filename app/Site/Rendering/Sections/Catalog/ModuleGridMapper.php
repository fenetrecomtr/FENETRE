<?php

namespace App\Site\Rendering\Sections\Catalog;

use App\Models\Cms\Page;
use App\Site\Catalog\Data\ModuleOffer;
use App\Site\Catalog\ModuleCatalog;
use App\Site\Catalog\ModuleIcons;
use App\Site\Catalog\ReadsBlockData;
use App\Site\Catalog\SectionKit;
use App\Site\Rendering\Sections\Content\Support\HeadingOutline;
use App\Site\Rendering\Sections\SectionMapper;
use App\Site\Rendering\SiteContext;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

/**
 * `module_grid` bloğu: etkin modüllerin dizini (tasarım sisteminin `services-index` bölümü). Modül anahtarları verildiyse
 * yalnız onlar, verilen sırayla; verilmediyse tüm etkin modüller. Fiyat gösterimi `show_prices` ile açılır; fiyatsız modül
 * satın alma durumunu (ek modül ya da teklif üzerine) gösterir. Profili yayımda olan modül kartı profile bağlanır.
 */
final class ModuleGridMapper implements SectionMapper
{
    use ReadsBlockData;

    public function __construct(
        private readonly SectionKit $kit,
        private readonly ModuleCatalog $modules,
        private readonly HeadingOutline $outline,
    ) {}

    public function key(): string
    {
        return 'module_grid';
    }

    public function render(array $data, SiteContext $context): Htmlable
    {
        $modules = $this->modules->chosen($context, $this->texts($data, 'module_keys'));

        if ($modules === []) {
            return new HtmlString('');
        }

        $showPrices = (bool) ($data['show_prices'] ?? false);

        $title = $this->kit->heading($this->text($data, 'title'), 'site_catalog.module_grid.title', $context);

        return view('site.catalog.sections.module-grid', [
            ...$this->kit->shared($context, withControls: false),
            'uid' => $this->outline->for($context)->claim('modules-'.substr(md5(implode('|', array_map(fn (ModuleOffer $module): string => $module->key, $modules))), 0, 8)),
            'title' => $title,
            'titleHidden' => $this->repeatsPageTitle($title, $context),
            'intro' => $this->text($data, 'intro'),
            'items' => $this->withoutRepeatedMeta(array_map(fn (ModuleOffer $module): array => $this->item($module, $showPrices, $context->locale), $modules)),
        ]);
    }

    /**
     * Her satırda aynı etiket (ör. "teklif üzerine") bilgi taşımaz: tek tip dizinde etiket yazılmaz.
     *
     * @param  list<array{title: string, description: ?string, href: ?string, meta: ?string, icon: ?string}>  $items
     * @return list<array{title: string, description: ?string, href: ?string, meta: ?string, icon: ?string}>
     */
    private function withoutRepeatedMeta(array $items): array
    {
        if (count($items) < 2 || count(array_unique(array_column($items, 'meta'))) !== 1) {
            return $items;
        }

        return array_map(fn (array $item): array => [...$item, 'meta' => null], $items);
    }

    /** Bölüm başlığı sayfanın kendi başlığıyla aynıysa görsel olarak gizlenir (belge anahattı korunur, ikinci kez okunmaz). */
    private function repeatsPageTitle(string $title, SiteContext $context): bool
    {
        if (! $context->subject instanceof Page) {
            return false;
        }

        $pageTitle = (string) $context->subject->translationFor($context->locale)?->displayTitle();

        return mb_strtolower(trim($pageTitle)) === mb_strtolower(trim($title));
    }

    /**
     * Dizin satırı (`services-index` sözleşmesi): başlık, açıklama, bağlantı ve sağdaki durum/fiyat etiketi.
     *
     * @return array{title: string, description: ?string, href: ?string, meta: ?string, icon: ?string}
     */
    private function item(ModuleOffer $module, bool $showPrices, string $locale): array
    {
        $meta = $this->modules->label($module, $showPrices, $locale);

        return ['title' => $module->name, 'description' => $module->description, 'href' => $module->profileHref, 'meta' => $meta, 'icon' => ModuleIcons::for($module->key)];
    }
}
