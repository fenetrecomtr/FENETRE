<?php

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Site araması sorgu sayacı: normalleştirilmiş sorgu başına arama ve sonuçsuz arama sayısı (kişisel veri yok).
 * Son aramasından `site.search.query_log.retention_days` gün geçen satırlar `model:prune` ile toplu silinir.
 */
#[Fillable(['locale', 'query_normalized', 'searches', 'zero_results', 'last_searched_at'])]
class SiteSearchQuery extends Model
{
    use MassPrunable;

    public $timestamps = false;

    protected $table = 'site_search_queries';

    protected function casts(): array
    {
        return ['last_searched_at' => 'datetime'];
    }

    /** @return Builder<static> Saklama süresi dolan satırlar. */
    public function prunable(): Builder
    {
        return static::query()->where('last_searched_at', '<', now()->subDays((int) config('site.search.query_log.retention_days')));
    }

    /** Sorguyu sayar (yoksa oluşturur); tek sorguyla atomiktir. */
    public static function record(string $locale, string $normalized, bool $zeroResults): void
    {
        static::query()->upsert(
            [[
                'locale' => $locale,
                'query_normalized' => $normalized,
                'searches' => 1,
                'zero_results' => $zeroResults ? 1 : 0,
                'last_searched_at' => now(),
            ]],
            ['locale', 'query_normalized'],
            [
                'searches' => DB::raw('searches + 1'),
                'zero_results' => $zeroResults ? DB::raw('zero_results + 1') : DB::raw('zero_results'),
                'last_searched_at' => now(),
            ],
        );
    }
}
