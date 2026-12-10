<?php

namespace App\Services\Search\Panel;

use App\Auth\Permission;
use App\Models\Dashboard\SearchDocument;
use App\Models\User;
use App\Services\Search\SearchDocumentSearcher;
use App\Services\Search\SearchEntityType;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Panel kayıt araması. Sonuç sızıntısına karşı çift kapı vardır:
 *  1. Sorgu, kullanıcının sahip olduğu `*.view` izinleriyle KISITLANIR (`required_permission`);
 *  2. Eşleşen her belgenin kaynak kaydı yüklenir ve kaydın politikası (`view`) ayrıca sorulur. Kaynak yoksa
 *     (silinmiş/yetim belge) ya da politika reddediyorsa sonuç elenir.
 * Kısa sorgu ve yetkisiz kullanıcı için veritabanına hiç gidilmez. Kullanıcı başına dakikalık sınır uygulanır.
 */
final class PanelSearch
{
    /** Kullanıcı başına dakikada en çok arama. */
    private const MAX_PER_MINUTE = 120;

    /** Arama motorundan istenen en çok belge sayısı (gruplara bölünmeden önce). */
    private const FETCH_LIMIT = 60;

    /** Sonuç gruplarının sabit sırası. */
    private const GROUP_ORDER = ['customer', 'license', 'installation', 'ticket', 'order', 'invoice', 'page', 'post', 'user'];

    public function __construct(
        private readonly SearchDocumentSearcher $searcher,
        private readonly SearchDocumentRegistry $registry,
        private readonly EntityUrlResolver $urls,
    ) {}

    public function search(User $user, SearchQuery $query, int $limitPerGroup): SearchResults
    {
        if (! $query->isSearchable() || $query->excludesRecords() || ! $user->is_active) {
            return new SearchResults;
        }

        $permissions = $this->permissionsOf($user);

        if ($permissions === []) {
            return new SearchResults;
        }

        if (! RateLimiter::attempt('panel-search:'.$user->getKey(), self::MAX_PER_MINUTE, fn (): bool => true, 60)) {
            return new SearchResults(rateLimited: true);
        }

        $locales = array_values(array_unique([app()->getLocale(), (string) config('app.fallback_locale')]));
        $documents = $this->searcher->search($this->needle($query), $permissions, $query->only, $locales, self::FETCH_LIMIT);

        return new SearchResults($this->guard($user, $documents, $limitPerGroup), degraded: $this->searcher->usedFallback());
    }

    /**
     * Kullanıcının sahip olduğu görüntüleme izinleri (`*.view`).
     *
     * @return list<string>
     */
    private function permissionsOf(User $user): array
    {
        return array_values(collect(Permission::cases())
            ->filter(fn (Permission $permission): bool => str_ends_with($permission->value, '.view') && $user->hasPermission($permission))
            ->map(fn (Permission $permission): string => $permission->value)
            ->all());
    }

    /** Telefon benzeri sorgular rakamlara indirilir (E.164 ve yerel yazımlar aynı biçime iner). */
    private function needle(SearchQuery $query): string
    {
        return preg_match('/^[\d\s+().-]+$/', $query->term) === 1 && strlen(preg_replace('/\D/', '', $query->term) ?? '') >= 3
            ? (string) preg_replace('/\D/', '', $query->term)
            : $query->folded;
    }

    /**
     * İkinci kapı: kaynak kaydı yükler, `view` politikasını sorar, adresi üretir ve türe göre gruplar.
     *
     * @param  Collection<int, SearchDocument>  $documents
     * @return array<string, list<SearchHit>>
     */
    private function guard(User $user, Collection $documents, int $limitPerGroup): array
    {
        $userLocale = app()->getLocale();
        $ordered = $documents->sortBy(fn (SearchDocument $document): int => $document->locale === $userLocale ? 0 : 1)->values();
        $groups = [];

        foreach ($ordered->groupBy(fn (SearchDocument $document): string => $document->entity_type->value) as $type => $typeDocuments) {
            $entity = SearchEntityType::from($type);
            $urls = $this->visibleUrls($user, $entity, array_values($typeDocuments->map(fn (SearchDocument $document): string => $document->entity_public_id)->unique()->all()));
            $seen = [];

            foreach ($typeDocuments as $document) {
                $url = $urls[$document->entity_public_id] ?? null;

                if ($url === null || isset($seen[$document->entity_public_id])) {
                    continue;
                }

                $seen[$document->entity_public_id] = true;
                $groups[$type][] = new SearchHit($entity, $document->entity_public_id, $document->title, $document->subtitle, $url);

                if (count($groups[$type]) >= $limitPerGroup) {
                    break;
                }
            }
        }

        uksort($groups, fn (string $a, string $b): int => array_search($a, self::GROUP_ORDER, true) <=> array_search($b, self::GROUP_ORDER, true));

        return $groups;
    }

    /**
     * Verilen kimliklerden kullanıcının GÖREBİLECEKLERİNİN adresleri (`public_id` => adres). Kaynak kayıtlar tür başına
     * tek sorguyla yüklenir; silinmiş/yetim kayıt ve `view` politikasının reddettiği kayıt sonuçta yer almaz.
     * Son kayıtlar ve palet açma eylemi de aynı kapıyı kullanır.
     *
     * @param  list<string>  $publicIds
     * @return array<string, string>
     */
    public function visibleUrls(User $user, SearchEntityType $type, array $publicIds): array
    {
        $builder = $this->registry->for($type);

        if ($builder === null || $publicIds === [] || ! $user->is_active) {
            return [];
        }

        $query = $builder->model()::query()->whereIn('public_id', $publicIds);

        if ($type === SearchEntityType::Installation) {
            $query->with('customer');
        }

        $urls = [];

        foreach ($query->get() as $record) {
            $allowed = $user->can('view', $record) && (! $this->urls->opensEditPage($type) || $user->can('update', $record));
            $url = $allowed ? $this->urls->url($type, $record) : null;

            if ($url !== null) {
                $urls[(string) $record->getAttribute('public_id')] = $url;
            }
        }

        return $urls;
    }
}
