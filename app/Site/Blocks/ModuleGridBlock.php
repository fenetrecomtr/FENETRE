<?php

namespace App\Site\Blocks;

use App\Enums\Cms\BlockSet;
use App\Site\Catalog\CatalogMarkdown;
use App\Site\Rendering\SiteContext;

/** CANLI: aktif modüller (katalogdan). Veri bağlama fiyat/katalog dalgasında tamamlanır. */
final class ModuleGridBlock extends Block
{
    public function icon(): string
    {
        return 'heroicon-o-puzzle-piece';
    }

    protected function fields(): array
    {
        return [
            BlockField::text('title', max: 160),
            BlockField::textarea('intro', max: 600),
            BlockField::stringList('module_keys', max: 30, itemMax: 50),
            BlockField::toggle('show_prices'),
        ];
    }

    /** @return list<BlockSet> */
    public function sets(): array
    {
        return [BlockSet::Page, BlockSet::Home];
    }

    /** Modül dizinindeki modüller; teklif usulü modülde tutar yazılmaz. */
    public function markdown(array $state, SiteContext $context): string
    {
        return app(CatalogMarkdown::class)->moduleGrid($state, $context);
    }
}
