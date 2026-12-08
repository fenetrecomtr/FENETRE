<?php

namespace App\Site\Blocks;

use App\Enums\Cms\BlockSet;

/** Görsel + metin bölümü: başlık, açıklama, madde işaretleri ve isteğe bağlı düğme. */
final class FeatureSplitBlock extends Block
{
    public function icon(): string
    {
        return 'heroicon-o-view-columns';
    }

    protected function fields(): array
    {
        return [
            BlockField::text('title', required: true, max: 160),
            BlockField::textarea('text', max: 800),
            BlockField::stringList('bullets', max: 10),
            BlockField::media('image'),
            BlockField::text('image_alt', max: 160),
            BlockField::select('image_position', ['left', 'right'], default: 'right'),
            BlockField::text('cta_label', max: 80),
            BlockField::url('cta_url'),
        ];
    }

    /** @return list<BlockSet> */
    public function sets(): array
    {
        return [BlockSet::Page, BlockSet::Home, BlockSet::Catalog];
    }
}
