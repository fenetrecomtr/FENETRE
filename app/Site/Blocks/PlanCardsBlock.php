<?php

namespace App\Site\Blocks;

use App\Enums\Cms\BlockSet;
use App\Site\Catalog\CatalogMarkdown;
use App\Site\Rendering\SiteContext;

/** CANLI: öne çıkan ya da seçili planların kartları (katalogdan). Veri bağlama fiyat dalgasında tamamlanır. */
final class PlanCardsBlock extends Block
{
    public function icon(): string
    {
        return 'heroicon-o-credit-card';
    }

    protected function fields(): array
    {
        return [
            BlockField::text('title', max: 160),
            BlockField::textarea('intro', max: 600),
            BlockField::stringList('plan_codes', max: 10, itemMax: 50),
        ];
    }

    /** @return list<BlockSet> */
    public function sets(): array
    {
        return [BlockSet::Page, BlockSet::Home];
    }

    /** Kartlarla aynı planlar ve fiyatlar. */
    public function markdown(array $state, SiteContext $context): string
    {
        return app(CatalogMarkdown::class)->planCards($state, $context);
    }
}
