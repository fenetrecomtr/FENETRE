<?php

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** Site araması sorgu sayacı: normalleştirilmiş sorgu başına arama ve sonuçsuz arama sayısı (kişisel veri yok). */
#[Fillable(['locale', 'query_normalized', 'searches', 'zero_results', 'last_searched_at'])]
class SiteSearchQuery extends Model
{
    public $timestamps = false;

    protected $table = 'site_search_queries';

    protected function casts(): array
    {
        return ['last_searched_at' => 'datetime'];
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
