<?php

namespace App\Site\Blocks;

use App\Enums\Cms\BlockSet;
use App\Site\Catalog\CatalogMarkdown;
use App\Site\Rendering\SiteContext;

/** CANLI: tüm planlar, fiyatlar ve dahil modüller (fiyat sayfası). */
final class PricingTableBlock extends Block
{
    public function icon(): string
    {
        return 'heroicon-o-table-cells';
    }

    protected function fields(): array
    {
        return [
            BlockField::text('title', max: 160),
            BlockField::textarea('intro', max: 600),
            BlockField::textarea('footnote', max: 400),
        ];
    }

    /** @return list<BlockSet> */
    public function sets(): array
    {
        return [BlockSet::Pricing];
    }

    /** Fiyat tablosu sayfada bir kez bulunur. */
    public function maxPerContent(): int
    {
        return 1;
    }

    /** Fiyat tablosuyla aynı planlar, fiyatlar ve dipnot. */
    public function markdown(array $state, SiteContext $context): string
    {
        return app(CatalogMarkdown::class)->pricingTable($state, $context);
    }
}
