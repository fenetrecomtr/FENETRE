<?php

namespace App\Site\Blocks;

use App\Enums\Cms\BlockSet;

/** Özellik ızgarası: ikon + başlık + kısa metin (2-12 öğe); isteğe bağlı madde listesi ve öne çıkan değer. */
final class FeatureGridBlock extends Block
{
    public function icon(): string
    {
        return 'heroicon-o-squares-2x2';
    }

    protected function fields(): array
    {
        return [
            BlockField::text('title', max: 160),
            BlockField::textarea('intro', max: 600),
            BlockField::select('columns', ['2', '3', '4'], default: '3'),
            BlockField::repeater('items', [BlockField::icon('icon'), BlockField::text('title', required: true, max: 120), BlockField::textarea('text', max: 400), BlockField::url('url'), BlockField::stringList('points', max: 6, itemMax: 120), BlockField::text('stat', max: 30), BlockField::text('stat_label', max: 80)], min: 2, max: 12),
        ];
    }

    /** @return list<BlockSet> */
    public function sets(): array
    {
        return [BlockSet::Page, BlockSet::Home, BlockSet::Catalog];
    }
}
