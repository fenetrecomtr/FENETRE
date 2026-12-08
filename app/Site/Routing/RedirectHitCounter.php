<?php

namespace App\Site\Routing;

use App\Models\Cms\Redirect;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Yönlendirme isabet sayacı. Her yönlendirmede veritabanı satırını güncellemek (satır kilidi + yazma) anonim
 * trafikle yük bindirir; isabetler önbellekte birikir ve `site:flush-redirect-hits` ile toplu yazılır.
 */
final class RedirectHitCounter
{
    private const PREFIX = 'site:redirect-hits:';

    /** Bir isabeti önbellekte sayar. */
    public function hit(int $redirectId): void
    {
        Cache::add(self::PREFIX.$redirectId, 0, now()->addDay());
        Cache::increment(self::PREFIX.$redirectId);
    }

    /** Biriken isabetleri veritabanına yazar ve sayaçları sıfırlar; yazılan yönlendirme sayısını döndürür. */
    public function flush(): int
    {
        $written = 0;

        Redirect::query()->select('id')->chunkById(500, function ($redirects) use (&$written): void {
            foreach ($redirects as $redirect) {
                $hits = (int) Cache::pull(self::PREFIX.$redirect->getKey(), 0);

                if ($hits > 0) {
                    Redirect::query()->whereKey($redirect->getKey())->update(['hits' => DB::raw('hits + '.$hits), 'last_hit_at' => now()]);
                    $written++;
                }
            }
        });

        return $written;
    }
}
