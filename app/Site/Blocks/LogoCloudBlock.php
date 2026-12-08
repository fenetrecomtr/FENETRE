<?php

namespace App\Site\Blocks;

use App\Enums\Cms\BlockSet;

/** Logo bulutu: izin alınmış müşteri/iş ortağı logoları. */
final class LogoCloudBlock extends Block
{
    public function icon(): string
    {
        return 'heroicon-o-building-office-2';
    }

    protected function fields(): array
    {
        return [
            BlockField::text('title', max: 160),
            BlockField::repeater('logos', [BlockField::media('media', required: true), BlockField::text('name', required: true, max: 120), BlockField::url('url')], min: 3, max: 20),
        ];
    }

    /** @return list<BlockSet> */
    public function sets(): array
    {
        return [BlockSet::Page, BlockSet::Home];
    }
}
