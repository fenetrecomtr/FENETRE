<?php

namespace App\Services\Search;

use Illuminate\Support\Facades\Http;
use Throwable;

/** Arama motorunun (Meilisearch) erişilebilirlik denetimi; kısa zaman aşımıyla panel isteğini yavaşlatmaz. */
final class SearchEngineHealth
{
    /** Bağlantı ve yanıt için en çok bekleme (saniye). */
    private const TIMEOUT_SECONDS = 1;

    /** Yapılandırılmış sürücü harici bir motor mu? (`database`/`collection` için denetim gerekmez.) */
    public function usesExternalEngine(): bool
    {
        return config('scout.driver') === 'meilisearch';
    }

    /** Meilisearch `/health` uç noktası "available" döndürüyor mu? */
    public function isReachable(): bool
    {
        try {
            $response = Http::timeout(self::TIMEOUT_SECONDS)->acceptJson()->get(rtrim((string) config('scout.meilisearch.host'), '/').'/health');

            return $response->successful() && $response->json('status') === 'available';
        } catch (Throwable) {
            return false;
        }
    }
}
