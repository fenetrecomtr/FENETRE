<?php

namespace App\Site\Blocks;

use App\Enums\Cms\BlockSet;

/** Vaka çalışmaları şeridi (1-12 vaka). Müşteri adı ve sonuçların doğruluğu ile yayın izni editörün sorumluluğundadır. */
final class CaseStudiesBlock extends Block
{
    public function icon(): string
    {
        return 'heroicon-o-briefcase';
    }

    protected function fields(): array
    {
        return [
            BlockField::text('title', max: 160),
            BlockField::textarea('description', max: 600),
            BlockField::repeater('items', [
                BlockField::text('title', required: true, max: 120),
                BlockField::text('client', max: 120),
                BlockField::text('tag', max: 40),
                BlockField::text('period', max: 40),
                BlockField::text('metric', max: 30),
                BlockField::text('metric_label', max: 80),
                BlockField::textarea('summary', max: 400),
                BlockField::url('url'),
            ], min: 1, max: 12),
            BlockField::text('cta_label', max: 80),
            BlockField::url('cta_url'),
        ];
    }

    /** @return list<BlockSet> */
    public function sets(): array
    {
        return [BlockSet::Page, BlockSet::Home];
    }
}
