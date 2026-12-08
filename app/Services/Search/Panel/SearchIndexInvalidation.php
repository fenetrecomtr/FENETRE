<?php

namespace App\Services\Search\Panel;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Kaynak model değişikliklerini arama dizinine yansıtan tek bağlantı noktası (`SearchServiceProvider::boot()`).
 * Kayıt kaydedilince/silinince/geri yüklenince belgeler, işlem tamamlandıktan sonra (rollback'te hiç) yenilenir.
 * Dizinleme hatası kaynak kaydı ASLA bozmaz: hata raporlanır, kayıt akışı sürer; `search:reindex` onarır.
 */
final class SearchIndexInvalidation
{
    /** Kayıt defterindeki tüm modeller ve ilişkili modelleri için olay dinleyicilerini bağlar. */
    public static function register(SearchDocumentRegistry $registry, SearchDocumentSyncer $syncer): void
    {
        foreach ($registry->all() as $builder) {
            $model = $builder->model();
            $watched = $builder->watchedAttributes();

            $model::saved(function (Model $record) use ($syncer, $watched): void {
                if ($record->wasRecentlyCreated || $watched === [] || $record->wasChanged($watched) || self::restored($record)) {
                    self::afterCommit(fn () => $syncer->sync($record));
                }
            });
            $model::deleted(fn (Model $record) => self::afterCommit(fn () => $syncer->sync($record)));

            foreach ($builder->relatedModels() as $related => $relation) {
                $touch = function (Model $child) use ($syncer, $relation): void {
                    $parent = $child->{$relation}()->withoutGlobalScopes()->first();

                    if ($parent instanceof Model) {
                        self::afterCommit(fn () => $syncer->sync($parent));
                    }
                };
                $related::saved($touch);
                $related::deleted($touch);
            }
        }
    }

    /** Silinmiş kayıt geri yüklendiyse (silinme zamanı temizlendi) belgeler yeniden kurulmalıdır. */
    private static function restored(Model $record): bool
    {
        return method_exists($record, 'getDeletedAtColumn') && $record->wasChanged($record->getDeletedAtColumn());
    }

    /** @param  callable(): void  $callback */
    private static function afterCommit(callable $callback): void
    {
        DB::afterCommit(function () use ($callback): void {
            try {
                $callback();
            } catch (Throwable $exception) {
                report($exception);
            }
        });
    }
}
