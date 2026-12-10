<?php

namespace App\Site\Blocks;

use App\Enums\Cms\BlockSet;

/** Logo bulutu: izin alınmış müşteri/iş ortağı logoları; görseli olmayan logo adıyla yazı olarak çizilir. Yerleşim: kayan şerit ya da çizgili hücre ızgarası. */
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
            BlockField::select('layout', ['marquee', 'grid'], default: 'marquee'),
            BlockField::repeater('logos', [BlockField::media('media'), BlockField::text('name', required: true, max: 120), BlockField::url('url')], min: 3, max: 20),
        ];
    }

    /** @return list<BlockSet> */
    public function sets(): array
    {
        return [BlockSet::Page, BlockSet::Home];
    }
}
