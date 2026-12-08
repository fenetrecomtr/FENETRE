<?php

namespace App\Site\Blocks;

use App\Enums\Cms\BlockSet;
use App\Site\Catalog\CatalogMarkdown;
use App\Site\Rendering\SiteContext;

/** CANLI: özellik grupları x planlar karşılaştırma matrisi. */
final class CompareTableBlock extends Block
{
    public function icon(): string
    {
        return 'heroicon-o-scale';
    }

    protected function fields(): array
    {
        return [
            BlockField::text('title', max: 160),
            BlockField::textarea('intro', max: 600),
        ];
    }

    /** @return list<BlockSet> */
    public function sets(): array
    {
        return [BlockSet::Compare, BlockSet::Pricing];
    }

    /** Karşılaştırma tablosu sayfada bir kez bulunur. */
    public function maxPerContent(): int
    {
        return 1;
    }

    /** Karşılaştırma tablosuyla aynı matris. */
    public function markdown(array $state, SiteContext $context): string
    {
        return app(CatalogMarkdown::class)->compareTable($state, $context);
    }
}
