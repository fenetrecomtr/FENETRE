<?php

namespace App\Site\Rendering\Sections\Marketing;

use App\Site\Rendering\PageAssets;
use App\Site\Rendering\Sections\Marketing\Support\BlockMedia;
use App\Site\Rendering\Sections\Marketing\Support\ButtonRows;
use App\Site\Rendering\Sections\Marketing\Support\EntryHeading;
use App\Site\Rendering\Sections\Marketing\Support\MarketingMapper;
use App\Site\Rendering\SiteContext;
use App\Support\DesignSystem\SystemMap;
use App\Support\Seo\SiteIdentity;

/**
 * `hero` bloğu: görsel varsa ürün sahneli `hero-product`, görselsiz ise tipografik `hero-manifesto`.
 * Başlık, sayfanın ilk bloğu olduğunda H1; aşağıda kullanılırsa H2'dir (bkz. `EntryHeading`).
 *
 * `badge` ile `eyebrow` tasarım sisteminde tek üst etiket olarak yan yana yazılır.
 */
final class HeroMapper extends MarketingMapper
{
    /** Sistem haritalı girişin stil dosyası (genel pakette değildir; yalnız harita çizilince yüklenir). */
    private const MAP_STYLE = 'resources/css/entries/site-system-map.css';

    public function __construct(
        private readonly BlockMedia $media,
        private readonly ButtonRows $buttons,
        private readonly SiteIdentity $identity,
        private readonly PageAssets $assets,
    ) {}

    public function key(): string
    {
        return 'hero';
    }

    protected function view(): string
    {
        return 'hero';
    }

    protected function viewData(array $data, SiteContext $context, int $index): ?array
    {
        $title = $this->text($data, 'title');

        if ($title === '') {
            return null;
        }

        $image = $this->media->one($data['image'] ?? null, $context->locale);

        if ($image !== null && $this->text($data, 'image_alt') !== '') {
            $image['alt'] = $this->text($data, 'image_alt');
        }

        return [
            'title' => $title,
            'eyebrow' => collect([$this->text($data, 'badge'), $this->text($data, 'eyebrow')])->filter()->implode(' · '),
            'subtitle' => $this->text($data, 'subtitle'),
            'actions' => $this->buttons->actions($data['buttons'] ?? null, $context->locale),
            'image' => $image,
            'clauses' => $this->lines($data, 'clauses'),
            'meta' => $this->pairs($data),
            'notes' => $this->notes($data),
            'caption' => $this->text($data, 'caption'),
            'headingTag' => EntryHeading::tag($context),
            'map' => $map = $this->map($data),
            'assets' => $map === null ? null : $this->assets->tags($context, 'system-map', [self::MAP_STYLE]),
            'wordmark' => $this->identity->name(),
        ];
    }

    /**
     * Sistem haritası: en az bir adlandırılmış düğüm varsa dolu, yoksa null (giriş görsel ya da manifesto olarak basılır).
     *
     * @param  array<string, mixed>  $data
     * @return array{core: string, nodes: list<array{side: string, label: string, caption: string, icon: string}>, labels: array<string, string>}|null
     */
    private function map(array $data): ?array
    {
        $nodes = [];

        foreach ($this->rows($data, 'map_nodes') as $row) {
            $label = $this->text($row, 'label');

            if ($label !== '') {
                $nodes[] = [
                    'side' => $this->text($row, 'map_side'),
                    'label' => $label,
                    'caption' => $this->text($row, 'caption'),
                    'icon' => $this->text($row, 'map_icon'),
                ];
            }
        }

        if ($nodes === []) {
            return null;
        }

        return [
            'core' => $this->text($data, 'map_core'),
            'nodes' => $nodes,
            'labels' => array_filter(array_combine(
                SystemMap::SIDES,
                array_map(fn (string $side): string => $this->text($data, 'map_label_'.$side), SystemMap::SIDES),
            ), static fn (string $label): bool => $label !== ''),
        ];
    }

    /**
     * Künye satırları; etiketi ya da değeri boş satır atılır.
     *
     * @param  array<string, mixed>  $data
     * @return list<array{label: string, value: string}>
     */
    private function pairs(array $data): array
    {
        $pairs = [];

        foreach ($this->rows($data, 'meta') as $row) {
            $label = $this->text($row, 'label');
            $value = $this->text($row, 'value');

            if ($label !== '' && $value !== '') {
                $pairs[] = ['label' => $label, 'value' => $value];
            }
        }

        return $pairs;
    }

    /**
     * Kenar notları; başlıksız not atılır, boş metin anahtarı yazılmaz.
     *
     * @param  array<string, mixed>  $data
     * @return list<array{title: string, text?: string}>
     */
    private function notes(array $data): array
    {
        $notes = [];

        foreach ($this->rows($data, 'notes') as $row) {
            $title = $this->text($row, 'title');

            if ($title !== '') {
                $notes[] = array_filter(['title' => $title, 'text' => $this->text($row, 'text')], static fn (string $value): bool => $value !== '');
            }
        }

        return $notes;
    }
}
