<?php

namespace App\Site\Blocks;

use App\Enums\Cms\BlockSet;

/** Numaralı adımlar; isteğe bağlı olarak HowTo yapısal verisi üretir. */
final class StepsBlock extends Block
{
    public function icon(): string
    {
        return 'heroicon-o-list-bullet';
    }

    protected function fields(): array
    {
        return [
            BlockField::text('title', max: 160),
            BlockField::repeater('items', [BlockField::text('title', required: true, max: 120), BlockField::textarea('text', required: true, max: 500)], min: 2, max: 10),
            BlockField::toggle('as_how_to'),
        ];
    }

    /** @return list<BlockSet> */
    public function sets(): array
    {
        return [BlockSet::Page, BlockSet::Home, BlockSet::Catalog];
    }
}
