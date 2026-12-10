<?php

namespace App\Site\Blocks;

use App\Enums\Cms\BlockSet;
use App\Site\Rendering\SiteContext;
use App\Support\DesignSystem\SystemMap;
use Closure;

/**
 * Sayfa girişi: tek H1 başlığı, alt başlık, en çok iki çağrı düğmesi ve ana görsel (LCP görseli).
 *
 * Sistem haritası (`map_*` alanları) doldurulduysa giriş görsel yerine ortalanmış üst yazı ve altında harita basar; harita düğümleri
 * kenar başlığıyla metin ikizine girer. Görselsiz giriş akış cümlelerini (`clauses`) ve künye satırlarını (`meta`); görselli giriş kenar notlarını (`notes`) ve
 * görsel alt yazısını (`caption`) basar. Metin çıkarımı da yalnız basılan alanları okur.
 */
final class HeroBlock extends Block
{
    public function icon(): string
    {
        return 'heroicon-o-rocket-launch';
    }

    protected function fields(): array
    {
        return [
            BlockField::text('badge', max: 60),
            BlockField::text('eyebrow', max: 80),
            BlockField::text('title', required: true, max: 160),
            BlockField::textarea('subtitle', max: 400),
            BlockField::repeater('buttons', [BlockField::text('label', required: true, max: 80), BlockField::url('url', required: true), BlockField::select('style', ['primary', 'secondary'], default: 'primary')], max: 2),
            BlockField::media('image'),
            BlockField::text('image_alt', max: 160),
            BlockField::stringList('clauses', max: 6, itemMax: 240),
            BlockField::repeater('meta', [BlockField::text('label', required: true, max: 60), BlockField::text('value', required: true, max: 120)], max: 6),
            BlockField::repeater('notes', [BlockField::text('title', required: true, max: 80), BlockField::textarea('text', max: 200)], max: 4),
            BlockField::text('caption', max: 200),
            BlockField::text('map_core', max: SystemMap::CORE_LABEL_LIMIT),
            BlockField::text('map_label_top', max: SystemMap::GROUP_LABEL_LIMIT),
            BlockField::text('map_label_start', max: SystemMap::GROUP_LABEL_LIMIT),
            BlockField::text('map_label_end', max: SystemMap::GROUP_LABEL_LIMIT),
            BlockField::text('map_label_bottom', max: SystemMap::GROUP_LABEL_LIMIT),
            BlockField::repeater('map_nodes', [
                BlockField::select('map_side', SystemMap::SIDES, required: true, default: 'top'),
                BlockField::text('label', required: true, max: SystemMap::LABEL_LIMIT),
                BlockField::text('caption', max: SystemMap::CAPTION_LIMIT),
                BlockField::select('map_icon', array_keys(SystemMap::ICONS), default: 'cube'),
            ], max: SystemMap::MAX_NODES_PER_SIDE * count(SystemMap::SIDES)),
        ];
    }

    /**
     * Genel kurallara ek olarak harita düğümleri kenar başına `SystemMap::MAX_NODES_PER_SIDE` ile sınırlanır;
     * fazlası çizimde sessizce atılacağı için editöre hata olarak gösterilir.
     */
    public function rules(array $state = []): array
    {
        $rules = parent::rules($state);

        $rules['map_nodes'][] = function (string $attribute, mixed $value, Closure $fail): void {
            $perSide = array_count_values(array_map(fn (mixed $node): string => is_array($node) ? (string) ($node['map_side'] ?? '') : '', (array) $value));

            if ($perSide !== [] && max($perSide) > SystemMap::MAX_NODES_PER_SIDE) {
                $fail(__('cms.errors.map_side_limit', ['max' => SystemMap::MAX_NODES_PER_SIDE]));
            }
        };

        return $rules;
    }

    public function searchText(array $state): string
    {
        return parent::searchText($this->printed($state));
    }

    public function markdown(array $state, SiteContext $context): string
    {
        $printed = $this->printed($state);

        if (! $this->hasMap($state)) {
            return parent::markdown($printed, $context);
        }

        // Harita metni düz alan sırasıyla değil, kenar başlığı altında düğümler olarak yazılır (hangi düğümün hangi kenarda olduğu korunur).
        $mapFields = ['map_core', 'map_label_top', 'map_label_start', 'map_label_end', 'map_label_bottom', 'map_nodes'];

        return trim(parent::markdown(array_diff_key($printed, array_flip($mapFields)), $context)."\n\n".$this->mapMarkdown($state));
    }

    /**
     * Harita düğümlerini Markdown'a yazar: merkez, ardından her kenarın başlığı ve çizilen düğümleri (etiketsiz ve sınırı aşan düğüm atılır).
     *
     * @param  array<string, mixed>  $state
     */
    private function mapMarkdown(array $state): string
    {
        $lines = array_filter([trim((string) ($state['map_core'] ?? ''))]);
        $nodes = collect($this->drawnNodes($state));

        foreach (SystemMap::SIDES as $side) {
            $sideNodes = $nodes->where('map_side', $side);

            if ($sideNodes->isEmpty()) {
                continue;
            }

            $heading = trim((string) ($state['map_label_'.$side] ?? ''));

            if ($heading !== '') {
                $lines[] = "\n**{$heading}**";
            }

            foreach ($sideNodes as $node) {
                $caption = trim($node['caption']);
                $lines[] = '- '.trim((string) $node['label']).($caption !== '' ? ": {$caption}" : '');
            }
        }

        return implode("\n", $lines);
    }

    /**
     * Seçilen giriş biçiminin basmadığı alanları atar: harita girişi görseli, notları, akış cümlelerini ve künyeyi basmaz (alt yazıyı basar);
     * görselli giriş akış cümlelerini ve künyeyi, görselsiz giriş notları ve alt yazıyı basmaz.
     *
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    private function printed(array $state): array
    {
        $dropped = match (true) {
            $this->hasMap($state) => ['image', 'image_alt', 'notes', 'clauses', 'meta'],
            filled($state['image'] ?? null) => ['clauses', 'meta'],
            default => ['notes', 'caption'],
        };

        $printed = array_diff_key($state, array_flip($dropped));

        if ($this->hasMap($state)) {
            $printed['map_nodes'] = $this->drawnNodes($state);
        }

        return $printed;
    }

    /**
     * Haritada gerçekten çizilen düğümler: çizimle aynı kırpma, sıra ve kenar sınırı (`SystemMap::sides()`).
     *
     * @param  array<string, mixed>  $state
     * @return list<array{map_side: string, label: string, caption: string}>
     */
    private function drawnNodes(array $state): array
    {
        $nodes = array_map(fn (array $node): array => [
            'side' => (string) ($node['map_side'] ?? ''),
            'label' => $node['label'] ?? '',
            'caption' => $node['caption'] ?? '',
        ], array_filter((array) ($state['map_nodes'] ?? []), is_array(...)));

        $drawn = [];

        foreach (SystemMap::sides($nodes) as $side => $group) {
            foreach ($group['nodes'] as $node) {
                $drawn[] = ['map_side' => $side, 'label' => $node['label'], 'caption' => $node['caption']];
            }
        }

        return $drawn;
    }

    /**
     * Giriş sistem haritası olarak basılır mı: en az bir adlandırılmış düğüm (eşleyiciyle aynı ölçüt).
     *
     * @param  array<string, mixed>  $state
     */
    private function hasMap(array $state): bool
    {
        return collect((array) ($state['map_nodes'] ?? []))->contains(fn (mixed $node): bool => is_array($node) && trim((string) ($node['label'] ?? '')) !== '');
    }

    /** @return list<BlockSet> */
    public function sets(): array
    {
        return [BlockSet::Page, BlockSet::Home, BlockSet::Catalog, BlockSet::Pricing, BlockSet::Compare, BlockSet::Contact];
    }

    /** Sayfada tek H1 bulunur. */
    public function maxPerContent(): int
    {
        return 1;
    }
}
