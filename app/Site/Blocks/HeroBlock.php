<?php

namespace App\Site\Blocks;

use App\Enums\Cms\BlockSet;
use App\Site\Rendering\SiteContext;

/**
 * Sayfa girişi: tek H1 başlığı, alt başlık, en çok iki çağrı düğmesi ve ana görsel (LCP görseli).
 *
 * Görselsiz giriş akış cümlelerini (`clauses`) ve künye satırlarını (`meta`); görselli giriş kenar notlarını (`notes`) ve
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
        ];
    }

    public function searchText(array $state): string
    {
        return parent::searchText($this->printed($state));
    }

    public function markdown(array $state, SiteContext $context): string
    {
        return parent::markdown($this->printed($state), $context);
    }

    /**
     * Seçilen giriş biçiminin basmadığı alanları atar.
     *
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    private function printed(array $state): array
    {
        return array_diff_key($state, array_flip(filled($state['image'] ?? null) ? ['clauses', 'meta'] : ['notes', 'caption']));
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
