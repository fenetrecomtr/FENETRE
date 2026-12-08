<?php

namespace App\Site\Blocks;

use App\Enums\Cms\BlockSet;

/** Müşteri alıntısı. Yapısal veride değerlendirme (Review) ÜRETİLMEZ. */
final class TestimonialBlock extends Block
{
    public function icon(): string
    {
        return 'heroicon-o-chat-bubble-left-right';
    }

    protected function fields(): array
    {
        return [
            BlockField::textarea('quote', required: true, max: 600),
            BlockField::text('author_name', required: true, max: 120),
            BlockField::text('author_title', max: 120),
            BlockField::media('avatar'),
        ];
    }

    /** @return list<BlockSet> */
    public function sets(): array
    {
        return [BlockSet::Page, BlockSet::Home];
    }
}
