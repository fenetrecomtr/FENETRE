<?php

namespace App\Site\Blocks;

use App\Enums\Cms\BlockSet;

/** Bölüm girişi: üst etiket, H2 başlık ve kısa metin. */
final class SectionIntroBlock extends Block
{
    public function icon(): string
    {
        return 'heroicon-o-bars-3-bottom-left';
    }

    protected function fields(): array
    {
        return [
            BlockField::text('eyebrow', max: 80),
            BlockField::text('title', required: true, max: 160),
            BlockField::textarea('text', max: 600),
        ];
    }

    /** @return list<BlockSet> */
    public function sets(): array
    {
        return [BlockSet::Page, BlockSet::Home, BlockSet::Catalog, BlockSet::Pricing, BlockSet::Compare, BlockSet::Contact];
    }
}
