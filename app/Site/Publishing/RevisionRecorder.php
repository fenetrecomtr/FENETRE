<?php

namespace App\Site\Publishing;

use App\Enums\Cms\RevisionEvent;
use App\Models\Cms\ContentTranslation;
use App\Models\Cms\Contracts\PublishableContent;
use App\Models\Cms\Revision;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * İçeriğin sürüm geçmişini yazar. Her sürüm; dil içeriğinin düzenlenebilir alanlarını, durumunu ve o dilin
 * SEO satırını içerir. Numara içerik+dil başına artan ve boşluksuzdur.
 */
final class RevisionRecorder
{
    /** SEO anlık görüntüsüne girmeyen (kayda özgü) kolonlar. */
    private const SEO_EXCLUDED = ['id', 'seoable_type', 'seoable_id', 'created_by', 'updated_by', 'created_at', 'updated_at'];

    /** Anlık görüntü; `$content` ana kayıt (sayfa, yazı, profil), `$translation` dil satırıdır. */
    public function record(Model&PublishableContent $content, ContentTranslation $translation, RevisionEvent $event, ?string $note = null): Revision
    {
        return DB::transaction(function () use ($content, $translation, $event, $note): Revision {
            $scope = [
                'revisionable_type' => $content->getMorphClass(),
                'revisionable_id' => $content->getKey(),
                'locale' => $translation->locale,
            ];

            $next = ((int) Revision::query()->where($scope)->lockForUpdate()->max('number')) + 1;

            $revision = Revision::query()->create([
                ...$scope,
                'number' => $next,
                'event' => $event,
                'snapshot' => $this->snapshot($content, $translation),
                'note' => $note,
                'created_by' => auth()->id(),
            ]);

            $this->prune($scope);

            return $revision;
        });
    }

    /**
     * Anlık görüntü: içerik alanları + durum + SEO satırı.
     *
     * @return array<string, mixed>
     */
    public function snapshot(Model&PublishableContent $content, ContentTranslation $translation): array
    {
        $fields = [];

        foreach ($translation::snapshotAttributes() as $attribute) {
            $fields[$attribute] = $translation->getAttribute($attribute);
        }

        $seo = $content->seo()->where('locale', $translation->locale)->first();

        return [
            'fields' => $fields,
            'status' => $translation->status->value,
            'seo' => $seo === null ? null : Arr::except($seo->attributesToArray(), self::SEO_EXCLUDED),
        ];
    }

    /**
     * En yeni N sürüm ile yayımlanmış tüm sürümler korunur; kalanı silinir.
     *
     * @param  array<string, mixed>  $scope
     */
    private function prune(array $scope): void
    {
        $keep = (int) config('site.revisions_keep');

        $keepIds = Revision::query()->where($scope)->orderByDesc('number')->limit($keep)->pluck('id');

        Revision::query()->where($scope)
            ->whereNotIn('id', $keepIds)
            ->where('event', '!=', RevisionEvent::Published->value)
            ->delete();
    }
}
