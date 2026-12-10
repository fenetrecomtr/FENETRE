<?php

namespace App\Site\Search\Listeners;

use App\Enums\Cms\CatalogSubject;
use App\Models\Cms\CatalogProfile;
use App\Models\Cms\FaqGroup;
use App\Models\Cms\FaqItem;
use App\Models\Module;
use App\Models\Plan;
use App\Site\Search\SearchIndexer;
use Illuminate\Database\Eloquent\Model;

/**
 * Yayın olayı üretmeyen kaynakların değişimini arama dizinine taşır: SSS öğeleri/grupları ile plan ve modülün
 * etkinlik durumu (pasif plan profili yayımdan düşer). Gözlemciler `SiteSearchServiceProvider` içinde bağlanır.
 */
final class SyncCatalogAndFaqDocuments
{
    public function __construct(private readonly SearchIndexer $indexer) {}

    /** SSS öğesi/grubu, plan ya da modül kaydedildi. */
    public function saved(FaqItem|FaqGroup|Plan|Module $model): void
    {
        foreach ($this->targets($model) as $target) {
            $this->indexer->syncAll($target);
        }
    }

    /** Öğe, grup, plan ya da modül silinmeden önce (grup silinirse öğeleri de gider). */
    public function deleting(FaqItem|FaqGroup|Plan|Module $model): void
    {
        foreach ($this->targets($model) as $target) {
            $this->indexer->forgetAll($target);
        }
    }

    /** @return iterable<Model> */
    private function targets(FaqItem|FaqGroup|Plan|Module $model): iterable
    {
        return match (true) {
            $model instanceof FaqItem => [$model->load('group')],
            $model instanceof FaqGroup => $model->items()->with('group')->get(),
            default => CatalogProfile::query()
                ->where('profilable_type', $model instanceof Plan ? CatalogSubject::Plan->value : CatalogSubject::Module->value)
                ->where('profilable_id', $model->getKey())
                ->get(),
        };
    }
}
