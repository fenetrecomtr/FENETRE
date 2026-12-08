<?php

namespace App\Services\Search;

use App\Models\Dashboard\SearchDocument;
use Illuminate\Database\Eloquent\Collection;
use Throwable;

/**
 * `search_documents` üzerinde yetki süzmeli Scout araması. Sorgu kullanıcının sahip olduğu izin kümesiyle
 * KISITLANIR (`required_permission`); izin kümesi boşsa veritabanına hiç gidilmez.
 *
 * Harici motor (Meilisearch) ulaşılamazsa istisna `report()` edilir ve arama bir kez `database` motoruna düşer;
 * `usedFallback()` çağırana "gelişmiş arama geçici olarak kullanılamıyor" notunu göstermesi için bilgi verir.
 */
final class SearchDocumentSearcher
{
    private bool $fallback = false;

    /**
     * @param  string  $foldedQuery  `SearchTextFolder::fold()` çıktısı.
     * @param  list<string>  $permissions  Kullanıcının sahip olduğu `*.view` izinleri.
     * @param  list<string>  $locales  Gösterilecek yerel kodlar (dile bağlı olmayan `und` her zaman eklenir).
     * @return Collection<int, SearchDocument>
     */
    public function search(string $foldedQuery, array $permissions, ?SearchEntityType $only = null, array $locales = [], int $limit = 40): Collection
    {
        $this->fallback = false;

        if ($foldedQuery === '' || $permissions === []) {
            return new Collection;
        }

        $run = fn (): Collection => $this->query($foldedQuery, $permissions, $only, $locales, $limit);

        try {
            $documents = $run();
        } catch (Throwable $exception) {
            if (config('scout.driver') === 'database') {
                throw $exception;
            }

            report($exception);
            $this->fallback = true;
            $documents = SearchDocument::usingEngine('database', $run);
        }

        // Aynı alaka düzeyinde ağırlığı yüksek (kesin eşleşme) belge önde; sıralama kararlıdır.
        return $documents->sortByDesc('weight')->values();
    }

    /** Son aramada `database` motoruna düşüldü mü? */
    public function usedFallback(): bool
    {
        return $this->fallback;
    }

    /**
     * @param  list<string>  $permissions
     * @param  list<string>  $locales
     * @return Collection<int, SearchDocument>
     */
    private function query(string $foldedQuery, array $permissions, ?SearchEntityType $only, array $locales, int $limit): Collection
    {
        return SearchDocument::search($foldedQuery)
            ->whereIn('required_permission', $permissions)
            ->when($only !== null, fn ($builder) => $builder->where('entity_type', $only?->value))
            ->whereIn('locale', array_values(array_unique([SearchDocument::LOCALE_NEUTRAL, ...$locales])))
            ->take($limit)
            ->get();
    }
}
