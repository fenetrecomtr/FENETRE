<?php

namespace App\Support\DesignSystem\Catalog;

use App\Http\Controllers\DesignSystem\StyleguideController;
use App\Support\DesignSystem\ComponentContract;
use App\Support\DesignSystem\ComponentManifest;
use App\Support\DesignSystem\ComponentProp;
use App\Support\DesignSystem\ComponentStatus;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;

/**
 * Katalog sayfalarının verisi: manifest (yapı), dil dosyaları (anlatım), kullanım taraması ve örnek kütüphanesi burada
 * birleştirilir. Görünümler yalnız hazır veriyi basar.
 */
final class ComponentCatalog
{
    /** Birbiriyle karıştırılan aileler: aile => "ne zaman kullanılmaz" metninde önerilen seçenekler (ilki metinde adıyla geçer). */
    public const ALTERNATIVES = [
        'alert' => ['callout', 'toast'], 'callout' => ['alert', 'toast'], 'toast' => ['alert', 'callout'],
        'dialog' => ['sheet', 'popover'], 'sheet' => ['dialog', 'popover'], 'popover' => ['dialog', 'tooltip'],
        'select' => ['combobox', 'select-menu'], 'combobox' => ['select', 'select-menu'], 'select-menu' => ['select', 'combobox'],
        'tooltip' => ['popover', 'hover-card'], 'hover-card' => ['tooltip', 'popover'],
        'tabs' => ['accordion'], 'accordion' => ['tabs'],
        'badge' => ['chip', 'tag-list'], 'chip' => ['badge', 'tag-list'], 'tag-list' => ['chip', 'badge'],
        'progress' => ['spinner', 'skeleton'], 'spinner' => ['progress', 'skeleton'], 'skeleton' => ['spinner', 'progress'],
        'table' => ['list', 'description-list'], 'list' => ['table', 'description-list'], 'description-list' => ['table', 'list'],
        'switch' => ['checkbox'], 'checkbox' => ['switch', 'radio'],
    ];

    /**
     * Aynı işi görenlerin kümeleri: her aile sayfasında "İlgili Bileşenler" olarak, ALTERNATIVES ile birleşip KARŞILIKLI listelenir
     * (A, B'yi anıyorsa B de A'yı anar). Yalnız var olan aileler gösterilir.
     */
    private const RELATED = [
        ['alert', 'callout', 'toast', 'status-banner', 'announcement-bar'],
        ['dialog', 'alert-dialog', 'sheet', 'popover', 'hover-card', 'tooltip'],
        ['select', 'combobox', 'select-menu', 'choice-group', 'radio', 'segmented'],
        ['tabs', 'accordion', 'collapsible', 'tab-bar'],
        ['badge', 'chip', 'chip-group', 'tag-list'],
        ['link', 'button', 'anchor', 'overlay-trigger'],
        ['progress', 'spinner', 'skeleton', 'tracker'],
        ['table', 'list', 'description-list', 'stat'],
        ['checkbox', 'switch', 'radio'],
        ['header', 'nav', 'mobile-menu', 'sidebar', 'tab-bar', 'breadcrumb', 'pagination', 'table-of-contents'],
        ['input', 'textarea', 'input-group', 'field', 'character-count', 'number-stepper'],
        ['avatar', 'avatar-group', 'byline'],
        ['dropdown-menu', 'select-menu', 'command-palette'],
        ['card', 'empty-state'],
    ];

    /**
     * Bileşen seçim ağacı (yazım kuralları sayfası): soru anahtarı (`ds_catalog.choice.<anahtar>`) => önerilen aileler. Soru metni
     * dil dosyasındadır; burada yalnız eşleme durur.
     */
    public const CHOICES = [
        'notice_now' => ['alert'], 'notice_inline' => ['callout'], 'notice_brief' => ['toast'],
        'task_block' => ['dialog'], 'task_confirm' => ['alert-dialog'], 'task_side' => ['sheet'],
        'hint_text' => ['tooltip'], 'hint_rich' => ['popover', 'hover-card'],
        'pick_short' => ['select'], 'pick_search' => ['combobox'], 'pick_few' => ['radio', 'choice-group'],
        'toggle_save' => ['checkbox'], 'toggle_now' => ['switch'],
        'wait_unknown' => ['spinner'], 'wait_known' => ['progress'], 'wait_layout' => ['skeleton'],
        'data_compare' => ['table'], 'data_pairs' => ['description-list'], 'data_plain' => ['list'],
        'content_parallel' => ['tabs'], 'content_sequence' => ['accordion'],
        'label_status' => ['badge'], 'label_choose' => ['chip'],
        'go_action' => ['button'], 'go_navigate' => ['link'],
    ];

    /** Dizin ve rapor kategorileri (manifest veri dosyası adı): gösterim sırası. */
    public const CATEGORIES = ['primitives', 'forms', 'data', 'navigation', 'overlays', 'sections'];

    private readonly ComponentManifest $manifest;

    private readonly ComponentFamilies $families;

    public function __construct(
        private readonly ComponentUsage $usage,
        private readonly SpecimenLibrary $specimens,
        private readonly ComponentExamples $examples,
        private readonly UsageSnippets $snippets,
        private readonly ComponentTokens $tokens,
    ) {
        $this->manifest = ComponentManifest::shared();
        $this->families = new ComponentFamilies($this->manifest);
    }

    /**
     * Bileşen dizini. Arama; bileşen adlarında, yerel adda, eş anlamlılarda, kullanım ve yap/yapma metinlerinde çalışır; büyük/küçük
     * harf, aksan (`ü` = `u`, `ı` = `i`) ve ayraç (`-`, `.`, boşluk) duyarsızdır ve her sözcük ayrı eşleşir (`table cell` bulur).
     *
     * @param  string|null  $status  Yalnız bu durumdaki aileler (`stable`, `reserve`, ...); null = hepsi
     * @return list<array{family: string, slug: string, name: string, category: string, use: string, status: ComponentStatus, files: int, since: string, unused: bool, haystack: string, visible: bool}>
     */
    public function index(string $query = '', ?string $status = null): array
    {
        $words = $this->words($query);
        $rows = [];

        foreach ($this->families->all() as $family => $members) {
            if ($status !== null && $members[0]->status->value !== $status) {
                continue;
            }

            $use = $this->familyText($family, 'use');
            $files = max(0, ...array_map(fn (ComponentContract $member): int => $this->usage->count($member->name), $members));
            $haystack = $this->fold(implode(' ', [
                ...array_map(fn (ComponentContract $member): string => $member->name, $members),
                $this->localName($family),
                (string) $this->langValue("ds_families.aliases.{$this->langKey($family)}"),
                $use,
                $this->familyText($family, 'do'),
                $this->familyText($family, 'dont'),
                isset(self::ALTERNATIVES[$family]) ? $this->familyText($family, 'avoid') : '',
            ]));

            $rows[] = [
                'family' => $family,
                'slug' => ComponentFamilies::slug($family),
                'name' => $this->localName($family),
                'category' => $this->categoryOf($family),
                'use' => $use,
                'status' => $members[0]->status,
                'files' => $files,
                'since' => $members[0]->since,
                'unused' => $files === 0,
                'haystack' => $haystack,
                // Eşleşmeyen satır gizlenir ama basılır: betik, aramayı sayfa yenilemeden genişletebilir.
                'visible' => $this->matches($haystack, $words),
            ];
        }

        return $rows;
    }

    /** Arama metnini aksansız, küçük harfli, ayraçsız sözcüklere böler (betikteki `foldSearch` ile aynı kural). */
    public function fold(string $text): string
    {
        // Türkçe büyük İ/I küçültmesi dile bağlıdır.
        if (app()->getLocale() === 'tr') {
            $text = strtr($text, ['İ' => 'i', 'I' => 'ı']);
        }

        return trim((string) preg_replace('/[^a-z0-9]+/', ' ', Str::ascii(Str::lower($text))));
    }

    /** @return list<string> */
    private function words(string $query): array
    {
        $folded = $this->fold($query);

        return $folded === '' ? [] : explode(' ', $folded);
    }

    /** @param  list<string>  $words */
    private function matches(string $haystack, array $words): bool
    {
        foreach ($words as $word) {
            if (! str_contains($haystack, $word)) {
                return false;
            }
        }

        return true;
    }

    /** Ailenin kategorisi (kök bileşenin kaynak veri dosyası). */
    public function categoryOf(string $family): string
    {
        $root = $this->manifest->category('x-ui.'.$family) ?? $this->manifest->category($this->families->members($family)[0]->name);

        return $root ?? 'primitives';
    }

    /** Ailenin yerel adı (`ds_families.names`); yazılmamışsa kod adı. */
    public function localName(string $family): string
    {
        return $this->langValue("ds_families.names.{$this->langKey($family)}") ?? 'x-ui.'.$family;
    }

    private function langKey(string $family): string
    {
        return ComponentFamilies::langKey($family);
    }

    private function langValue(string $key): ?string
    {
        return Lang::has($key) ? (string) trans($key) : null;
    }

    /**
     * Bir bileşen ailesinin sayfa verisi; aile yoksa null.
     *
     * @param  array<string, mixed>  $viewData  Örneklerin derleneceği katalog verisi
     * @return array<string, mixed>|null
     */
    public function family(string $slug, array $viewData): ?array
    {
        $family = $this->families->fromSlug($slug);

        if ($family === null) {
            return null;
        }

        $members = $this->families->members($family);
        $names = array_map(fn (ComponentContract $member): string => $member->name, $members);
        $examples = [];

        // Aile sayfasındaki örnekler özellik tablosunu tekrar etmez: tablo aşağıda üyenin kendi bölümündedir.
        View::share('sgFamilyPage', true);

        try {
            foreach ($this->specimens->showing($names, array_keys(StyleguideController::PAGES)) as ['page' => $page, 'id' => $id]) {
                $examples[] = ['page' => $page, 'id' => $id, 'html' => $this->specimens->render($page, $id, [...$viewData, 'page' => $page])];
            }
        } finally {
            View::share('sgFamilyPage', false);
        }

        $accessibility = [];

        foreach ($members as $member) {
            $accessibility[$member->name] = ComponentAccessibility::for($member->key());
        }

        $sorted = array_keys($this->families->all());
        $position = (int) array_search($family, $sorted, true);
        $neighbour = fn (?string $name): ?array => $name === null ? null : ['name' => $this->localName($name), 'slug' => ComponentFamilies::slug($name)];

        return [
            'family' => $family,
            'slug' => $slug,
            'title' => $this->localName($family),
            'code' => 'x-ui.'.$family,
            'category' => $this->categoryOf($family),
            'use' => $this->familyText($family, 'use'),
            'do' => $this->familyText($family, 'do'),
            'dont' => $this->familyText($family, 'dont'),
            'avoid' => isset(self::ALTERNATIVES[$family]) ? $this->familyText($family, 'avoid') : null,
            'alternatives' => array_map(fn (string $name): array => ['name' => 'x-ui.'.$name, 'slug' => ComponentFamilies::slug($name)], self::ALTERNATIVES[$family] ?? []),
            'related' => array_map(fn (string $name): array => ['name' => $this->localName($name), 'code' => 'x-ui.'.$name, 'slug' => ComponentFamilies::slug($name)], $this->related($family)),
            'previous' => $neighbour($sorted[$position - 1] ?? null),
            'next' => $neighbour($sorted[$position + 1] ?? null),
            'snippet' => $this->snippet($family),
            'anatomy' => $this->langList('ds_catalog.anatomy.'.$this->langKey($family)),
            'tokens' => $this->tokens->for($family),
            'accessibility' => $accessibility,
            'members' => array_map(fn (ComponentContract $member): array => [
                'contract' => $member,
                'files' => $this->usage->count($member->name),
                'matrix' => $this->examples->matrix($member),
                'states' => $this->examples->states($member),
            ], $members),
            'examples' => $examples,
        ];
    }

    /**
     * Aileyle aynı işi gören aileler (karşılıklı): `RELATED` kümeleri ile `ALTERNATIVES` bağlarının birleşimi.
     *
     * @return list<string>
     */
    public function related(string $family): array
    {
        $related = [];

        foreach (self::RELATED as $group) {
            if (in_array($family, $group, true)) {
                array_push($related, ...$group);
            }
        }

        foreach (self::ALTERNATIVES as $name => $alternatives) {
            if ($name === $family) {
                array_push($related, ...$alternatives);
            } elseif (in_array($family, $alternatives, true)) {
                $related[] = $name;
            }
        }

        $known = array_keys($this->families->all());
        $related = array_values(array_filter(array_unique($related), fn (string $name): bool => $name !== $family && in_array($name, $known, true)));
        sort($related);

        return $related;
    }

    /**
     * Bileşen seçim ağacı satırları: soru, önerilen ailelerin yerel adı ve bağlantısı.
     *
     * @return list<array{question: string, choices: list<array{name: string, slug: string}>}>
     */
    public function choices(): array
    {
        $known = array_keys($this->families->all());
        $rows = [];

        foreach (self::CHOICES as $key => $families) {
            $rows[] = [
                'question' => (string) __('ds_catalog.choice.'.$key),
                'choices' => array_values(array_map(
                    fn (string $family): array => ['name' => $this->localName($family), 'slug' => ComponentFamilies::slug($family)],
                    array_filter($families, fn (string $family): bool => in_array($family, $known, true)),
                )),
            ];
        }

        return $rows;
    }

    /** @return list<array{term: string, text: string}>|null Dil dosyasındaki `parça => açıklama` listesi; yazılmamışsa null. */
    private function langList(string $key): ?array
    {
        if (! Lang::has($key)) {
            return null;
        }

        $list = [];

        foreach ((array) trans($key) as $part) {
            $list[] = ['term' => (string) $part['term'], 'text' => (string) $part['text']];
        }

        return $list;
    }

    /**
     * Durum/kullanım raporu: her bileşen için durum, kullanım (bileşeni anan dosya sayısı) ve tutarsızlık bilgisi.
     *
     * @param  string  $filter  `all` | `mismatch` (tutarsızlar) | `unused` (hiçbir ürün sayfasında kullanılmayanlar)
     * @param  string  $sort  `name` | `status` | `files` (`files` çoktan aza)
     * @return list<array{name: string, slug: string, status: ComponentStatus, count: int, mismatch: bool}>
     */
    public function report(string $filter = 'all', string $sort = 'name'): array
    {
        $rows = array_values(array_map(function (ComponentContract $contract): array {
            $count = $this->usage->count($contract->name);

            return [
                'name' => $contract->name,
                'slug' => ComponentFamilies::slug(ComponentFamilies::of($contract->name)),
                'status' => $contract->status,
                'count' => $count,
                'mismatch' => self::mismatches($contract->status, $count),
            ];
        }, $this->manifest->all()));

        $rows = array_values(array_filter($rows, fn (array $row): bool => match ($filter) {
            'mismatch' => $row['mismatch'],
            'unused' => $row['count'] === 0,
            default => true,
        }));

        usort($rows, fn (array $a, array $b): int => match ($sort) {
            'status' => [$a['status']->value, $a['name']] <=> [$b['status']->value, $b['name']],
            'files' => [$b['count'], $a['name']] <=> [$a['count'], $b['name']],
            default => $a['name'] <=> $b['name'],
        });

        return $rows;
    }

    /**
     * Makine okunur manifest: sürüm, denetim tarihi ve her bileşenin yapısı (araçlar ve AI agent'lar için; düz yazı içermez).
     *
     * @return array<string, mixed>
     */
    public function export(): array
    {
        $components = [];

        foreach ($this->manifest->all() as $name => $contract) {
            $components[] = [
                'name' => $name,
                'family' => ComponentFamilies::of($name),
                'category' => $this->manifest->category($name),
                'status' => $contract->status->value,
                'since' => $contract->since,
                'successor' => $contract->successor,
                'files' => $this->usage->count($name),
                'props' => array_map(fn (ComponentProp $prop): array => [
                    'name' => $prop->name,
                    'type' => $prop->type,
                    'allowed' => $prop->allowed,
                    'default' => $prop->default,
                    'required' => $prop->required,
                ], $contract->props),
                'slots' => $contract->slots,
                'events' => $contract->events,
                'keyboard' => array_keys($contract->keyboard),
            ];
        }

        return [
            'version' => ComponentManifest::VERSION,
            'audited_on' => ComponentManifest::AUDITED_ON,
            'count' => count($components),
            'components' => $components,
        ];
    }

    /**
     * Sürüm notları: dil dosyasındaki `"2.3: ilk madde; ikinci madde"` satırları sürüm, tarih ve madde listesine ayrılır.
     *
     * @return list<array{version: string, date: string|null, items: list<string>}>
     */
    public function changelog(): array
    {
        $entries = [];

        foreach ((array) trans('ds_catalog.rules.changelog') as $line) {
            if (preg_match('/^(\d+\.\d+)\s*:\s*(.+)$/su', (string) $line, $match) !== 1) {
                continue;
            }

            $items = preg_split('/\s*;\s+/u', rtrim(trim($match[2]), '.')) ?: [];

            $entries[] = [
                'version' => $match[1],
                'date' => ComponentManifest::RELEASES[$match[1]] ?? null,
                'items' => array_map(fn (string $item): string => Str::ucfirst($item).'.', $items),
            ];
        }

        return $entries;
    }

    /** Yedek ama kullanılan, kararlı ama kullanılmayan ya da kullanımdan kalkacak olup hâlâ çağrılan bileşen tutarsızdır. */
    public static function mismatches(ComponentStatus $status, int $count): bool
    {
        return match ($status) {
            ComponentStatus::Stable => $count === 0,
            ComponentStatus::Reserve, ComponentStatus::Deprecated => $count > 0,
            ComponentStatus::Experimental => false,
        };
    }

    /**
     * Ailenin kendi sayfasında açılan parçacığı; aile yoksa null.
     *
     * @return array{family: string, slug: string, title: string, html: string}|null
     */
    public function standaloneSnippet(string $slug): ?array
    {
        $family = $this->families->fromSlug($slug);
        $html = $family === null ? null : $this->snippets->render($family);

        return $html === null ? null : ['family' => $family, 'slug' => $slug, 'title' => 'x-ui.'.$family, 'html' => $html];
    }

    /**
     * @return array{code: string, html: ?string}|null `html` null ise parçacık yalnız kendi sayfasında çizilir
     */
    private function snippet(string $family): ?array
    {
        $code = $this->snippets->code($family);

        return $code === null ? null : ['code' => $code, 'html' => $this->snippets->needsOwnPage($family) ? null : $this->snippets->render($family)];
    }

    private function familyText(string $family, string $part): string
    {
        return (string) __('ds_catalog.families.'.ComponentFamilies::langKey($family).'.'.$part);
    }
}
