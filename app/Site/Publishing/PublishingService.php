<?php

namespace App\Site\Publishing;

use App\Enums\Cms\PublishStatus;
use App\Enums\Cms\RevisionEvent;
use App\Models\Cms\ContentTranslation;
use App\Models\Cms\Contracts\PublishableContent;
use App\Site\Blocks\BlockRegistry;
use App\Site\Exceptions\PublishingException;
use App\Site\Publishing\Events\ContentPublished;
use App\Site\Publishing\Events\ContentUnpublished;
use App\Site\Routing\SiteRouteRegistrar;
use App\Site\Routing\SlugGuard;
use App\Support\Seo\SeoEpoch;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * İçeriğin yayın yaşam döngüsünün TEK girişi (sayfa, yazı, katalog profili).
 *
 * Durum dil başına yürür: taslak -> zamanlanmış -> yayımlanmış -> arşivlenmiş. Her geçiş tek işlemde;
 * satırı kilitler, iyimser sürümü denetler, sürüm geçmişine yazar, yol dizinini eşitler ve işlem
 * tamamlanınca SEO sayacını artırıp olayı gönderir. Yetki denetimi çağıranındır (politika).
 */
final class PublishingService
{
    public function __construct(
        private readonly BlockRegistry $blocks,
        private readonly SlugGuard $slugs,
        private readonly SiteRouteRegistrar $routes,
        private readonly RevisionRecorder $revisions,
    ) {}

    /**
     * İçeriği dilde yayımlar; `$at` gelecekteyse zamanlar.
     *
     * @param  int|null  $expectedLockVersion  Formun gördüğü sürüm; farklıysa `StaleContentException`.
     *
     * @throws PublishingException Eksik/geçersiz alan varsa.
     */
    public function publish(Model&PublishableContent $content, string $locale, ?CarbonInterface $at = null, ?int $expectedLockVersion = null): ContentTranslation
    {
        return DB::transaction(function () use ($content, $locale, $at, $expectedLockVersion): ContentTranslation {
            $translation = $this->lockedTranslation($content, $locale);
            $translation->assertFresh($expectedLockVersion);

            $translation->blocks = $this->assertPublishable($content, $translation);

            if ($at !== null && $at->isFuture()) {
                return $this->markScheduled($content, $translation, $at);
            }

            return $this->markPublished($content, $translation, $at);
        });
    }

    /** Yayımlanmış ya da zamanlanmış içeriği taslağa alır (adres 404 verir). */
    public function unpublish(Model&PublishableContent $content, string $locale, ?int $expectedLockVersion = null): ContentTranslation
    {
        return $this->withdraw($content, $locale, PublishStatus::Draft, $expectedLockVersion);
    }

    /** İçeriği arşivler (adres kalıcı kaldırıldı: 410 verir). */
    public function archive(Model&PublishableContent $content, string $locale, ?int $expectedLockVersion = null): ContentTranslation
    {
        return $this->withdraw($content, $locale, PublishStatus::Archived, $expectedLockVersion);
    }

    /**
     * Zamanı gelmiş zamanlanmış satırı yayına alır; satır artık zamanlanmış değilse (başkası işledi) null döner.
     * Yayın anı, planlanan andır (işlenme anı değil).
     */
    public function publishDue(ContentTranslation $translation): ?ContentTranslation
    {
        return DB::transaction(function () use ($translation): ?ContentTranslation {
            $fresh = $translation::query()->whereKey($translation->getKey())->lockForUpdate()->first();

            if (! $fresh instanceof ContentTranslation
                || $fresh->status !== PublishStatus::Scheduled
                || $fresh->scheduled_at === null
                || $fresh->scheduled_at->isFuture()) {
                return null;
            }

            $content = $fresh->content();
            $fresh->blocks = $this->assertPublishable($content, $fresh);

            return $this->markPublished($content, $fresh, $fresh->scheduled_at);
        });
    }

    /**
     * Yayına engel olan eksikleri listeler (boşsa yayımlanabilir). Yazma yapmaz.
     *
     * @return list<string>
     */
    public function problems(Model&PublishableContent $content, ContentTranslation $translation): array
    {
        return $this->inspect($content, $translation)['problems'];
    }

    /**
     * Eksikleri ve blokların doğrulanmış/normalleştirilmiş halini tek geçişte verir (bloklar yalnız sorun yoksa dolu).
     *
     * @return array{problems: list<string>, blocks: list<array{type: string, data: array<string, mixed>}>}
     */
    private function inspect(Model&PublishableContent $content, ContentTranslation $translation): array
    {
        $problems = [];
        $blocks = [];

        if (trim($translation->displayTitle()) === '') {
            $problems[] = __('cms.errors.title_required');
        }

        if (! $this->slugs->isValid((string) $translation->contentSlug())) {
            $problems[] = __('cms.errors.slug_invalid', ['slug' => (string) $translation->contentSlug()]);
        }

        try {
            $blocks = $this->blocks->validateBlocks($translation->blocks ?? [], $content->blockSet());
        } catch (ValidationException $exception) {
            $problems = [...$problems, ...collect($exception->errors())->flatten()->all()];
        }

        return ['problems' => $problems, 'blocks' => $blocks];
    }

    /**
     * Yayın kapısı: sorun varsa istisna, yoksa temizlenmiş/normalleştirilmiş bloklar.
     *
     * @return list<array<string, mixed>>
     */
    private function assertPublishable(Model&PublishableContent $content, ContentTranslation $translation): array
    {
        if ($content->isUnavailable()) {
            throw new PublishingException([__('cms.errors.content_unavailable')]);
        }

        $inspection = $this->inspect($content, $translation);

        if ($inspection['problems'] !== []) {
            throw new PublishingException($inspection['problems']);
        }

        return $inspection['blocks'];
    }

    private function markPublished(Model&PublishableContent $content, ContentTranslation $translation, ?CarbonInterface $at): ContentTranslation
    {
        $wasLive = $translation->status === PublishStatus::Published;

        $translation->status = PublishStatus::Published;
        $translation->published_at = $wasLive ? ($translation->published_at ?? now()) : ($at ?? now());
        $translation->scheduled_at = null;
        $translation->content_updated_at = now();
        $translation->save();

        $this->revisions->record($content, $translation, RevisionEvent::Published);
        $this->routes->syncWithDependents($content, [$translation->locale]);

        $this->afterCommit(new ContentPublished($content, $translation->locale));

        return $translation;
    }

    private function markScheduled(Model&PublishableContent $content, ContentTranslation $translation, CarbonInterface $at): ContentTranslation
    {
        $translation->status = PublishStatus::Scheduled;
        $translation->scheduled_at = $at;
        $translation->published_at = null;
        $translation->save();

        $this->revisions->record($content, $translation, RevisionEvent::Scheduled);
        $this->routes->syncWithDependents($content, [$translation->locale]);

        $this->afterCommit(new ContentUnpublished($content, $translation->locale));

        return $translation;
    }

    private function withdraw(Model&PublishableContent $content, string $locale, PublishStatus $status, ?int $expectedLockVersion): ContentTranslation
    {
        return DB::transaction(function () use ($content, $locale, $status, $expectedLockVersion): ContentTranslation {
            $translation = $this->lockedTranslation($content, $locale);
            $translation->assertFresh($expectedLockVersion);

            $translation->status = $status;
            $translation->scheduled_at = null;
            $translation->save();

            $this->revisions->record($content, $translation, RevisionEvent::Unpublished, $status === PublishStatus::Archived ? 'archived' : null);
            $this->routes->syncWithDependents($content, [$locale]);

            $this->afterCommit(new ContentUnpublished($content, $locale, $status === PublishStatus::Archived));

            return $translation;
        });
    }

    /** Dil satırını kilitleyerek okur; yoksa yayınlanacak içerik de yoktur. */
    private function lockedTranslation(Model&PublishableContent $content, string $locale): ContentTranslation
    {
        $translation = $content->translations()->where('locale', $locale)->lockForUpdate()->first();

        if (! $translation instanceof ContentTranslation) {
            throw new PublishingException([__('cms.errors.translation_missing', ['locale' => $locale])]);
        }

        return $translation;
    }

    /** SEO sayacını ve olayı işlem tamamlanınca gönderir (yarım veri dışarı çıkmaz). */
    private function afterCommit(object $event): void
    {
        DB::afterCommit(static function () use ($event): void {
            SeoEpoch::bump();
            event($event);
        });
    }
}
