<?php

namespace App\Site\Search\Listeners;

use App\Enums\Cms\PageKind;
use App\Models\Cms\FaqItem;
use App\Models\Cms\Page;
use App\Site\Publishing\Events\ContentPublished;
use App\Site\Publishing\Events\ContentUnpublished;
use App\Site\Search\SearchIndexer;

/**
 * Yayın olaylarını arama dizinine yansıtır: yayımlanan ya da güncellenen içerik yazılır, yayından kalkan silinir.
 * Olay yayın işlemi tamamlandıktan sonra gönderilir; harici motor hatası yayını bozmaz (bkz. `SearchIndexer`).
 */
final class SyncSearchDocument
{
    public function __construct(private readonly SearchIndexer $indexer) {}

    public function handle(ContentPublished|ContentUnpublished $event): void
    {
        $this->indexer->sync($event->content, $event->locale);

        // SSS öğelerinin adresi SSS sayfasından gelir: sayfa yayına girince ya da kalkınca öğeler eşitlenir.
        if ($event->content instanceof Page && $event->content->kind === PageKind::Faq) {
            FaqItem::query()->with('group')->each(fn (FaqItem $item) => $this->indexer->sync($item, $event->locale));
        }
    }
}
