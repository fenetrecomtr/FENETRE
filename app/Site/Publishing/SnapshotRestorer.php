<?php

namespace App\Site\Publishing;

use App\Enums\Cms\PublishStatus;
use App\Enums\Cms\RevisionEvent;
use App\Models\Cms\ContentTranslation;
use App\Models\Cms\Contracts\PublishableContent;
use App\Models\Cms\Revision;
use App\Models\Cms\SeoMeta;
use App\Site\Blocks\BlockRegistry;
use App\Site\Exceptions\PublishingException;
use App\Site\Routing\SiteRouteRegistrar;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Bir sürümü geri yükler: o andaki içerik alanlarını ve SEO satırını dil satırına yazar.
 * Yayın durumu değişmez (geri yükleme yayına almaz); yayımdaki içeriğin slug'ı değişirse yol dizini eşitlenir.
 * Geri yüklemenin kendisi yeni bir sürüm olarak kaydedilir; geçmiş silinmez.
 */
final class SnapshotRestorer
{
    public function __construct(
        private readonly RevisionRecorder $revisions,
        private readonly SiteRouteRegistrar $routes,
        private readonly BlockRegistry $blocks,
    ) {}

    public function restore(Revision $revision, ?int $expectedLockVersion = null): ContentTranslation
    {
        return DB::transaction(function () use ($revision, $expectedLockVersion): ContentTranslation {
            $class = Relation::getMorphedModel($revision->revisionable_type);
            $content = $class === null ? null : $class::query()->find($revision->revisionable_id);
            $translation = $content instanceof PublishableContent
                ? $content->translations()->where('locale', $revision->locale)->lockForUpdate()->first()
                : null;

            if (! $content instanceof PublishableContent || ! $translation instanceof ContentTranslation) {
                throw new PublishingException([__('cms.errors.translation_missing', ['locale' => (string) $revision->locale])]);
            }

            $translation->assertFresh($expectedLockVersion);

            $translation->forceFill(Arr::get($revision->snapshot, 'fields', []));

            // Canlıdaki çeviriye geri yüklenen bloklar yayın kapısından geçer: eski sürümde kalmış geçersiz
            // adres/alan canlıya doğrulanmadan basılmaz (taslakta doğrulama yayın anına bırakılır).
            if ($translation->status === PublishStatus::Published) {
                try {
                    $translation->blocks = $this->blocks->validateBlocks($translation->blocks ?? [], $content->blockSet());
                } catch (ValidationException $exception) {
                    $reasons = [];

                    foreach ($exception->errors() as $messages) {
                        array_push($reasons, ...$messages);
                    }

                    throw new PublishingException($reasons);
                }
            }

            $translation->save();
            $this->restoreSeo($content, $revision);

            $this->revisions->record($content, $translation, RevisionEvent::Restored, __('cms.revisions.restored_from', ['number' => $revision->number]));
            $this->routes->syncWithDependents($content, [$translation->locale]);

            return $translation;
        });
    }

    /** Anlık görüntüdeki SEO satırını geri yazar; görüntüde SEO yoksa mevcut satıra dokunmaz. */
    private function restoreSeo(Model $content, Revision $revision): void
    {
        $seo = Arr::get($revision->snapshot, 'seo');

        if (! is_array($seo)) {
            return;
        }

        SeoMeta::query()->updateOrCreate(
            ['seoable_type' => $content->getMorphClass(), 'seoable_id' => $content->getKey(), 'locale' => $revision->locale],
            Arr::except($seo, ['locale']),
        );
    }
}
