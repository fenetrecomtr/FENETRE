<?php

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** Bulunamayan (404) yolların sayacı: yönlendirme önerisi için en çok istenenleri gösterir. */
#[Fillable(['locale', 'path', 'hits', 'last_seen_at', 'referrer'])]
class NotFoundHit extends Model
{
    public $timestamps = false;

    protected $table = 'cms_not_found_hits';

    protected function casts(): array
    {
        return ['last_seen_at' => 'datetime'];
    }

    /** Yolu sayar (yoksa oluşturur); tek sorguyla atomiktir. */
    public static function record(?string $locale, string $path, ?string $referrer = null): void
    {
        $path = mb_substr($path, 0, 191);

        static::query()->upsert(
            [[
                'locale' => $locale,
                'path' => $path,
                'hits' => 1,
                'last_seen_at' => now(),
                'referrer' => $referrer === null ? null : mb_substr($referrer, 0, 255),
            ]],
            ['path', 'locale'],
            ['hits' => DB::raw('hits + 1'), 'last_seen_at' => now()],
        );
    }
}
