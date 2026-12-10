<?php

namespace App\Site\Blocks;

use App\Enums\Cms\BlockSet;

/** İndirilebilir dosya (medya kütüphanesinden) ve açıklaması. */
final class DownloadBlock extends Block
{
    public function icon(): string
    {
        return 'heroicon-o-arrow-down-tray';
    }

    protected function fields(): array
    {
        return [
            BlockField::text('title', required: true, max: 160),
            BlockField::textarea('description', max: 400),
            BlockField::document('media', required: true),
            BlockField::text('button_label', max: 80),
        ];
    }

    /** @return list<BlockSet> */
    public function sets(): array
    {
        return [BlockSet::Page, BlockSet::Catalog];
    }
}
