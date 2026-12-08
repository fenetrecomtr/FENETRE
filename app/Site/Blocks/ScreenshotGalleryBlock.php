<?php

namespace App\Site\Blocks;

use App\Enums\Cms\BlockSet;

/** Ekran görüntüsü galerisi: seçilen kayıtlar ya da ürün alanına göre filtre. */
final class ScreenshotGalleryBlock extends Block
{
    public function icon(): string
    {
        return 'heroicon-o-photo';
    }

    protected function fields(): array
    {
        return [
            BlockField::text('title', max: 160),
            BlockField::select('area', ['erp', 'crm', 'module', 'general']),
            BlockField::referenceList('screenshot_ids', 'cms_screenshots,id', max: 24),
        ];
    }

    /** @return list<BlockSet> */
    public function sets(): array
    {
        return [BlockSet::Page, BlockSet::Home, BlockSet::Catalog];
    }
}
