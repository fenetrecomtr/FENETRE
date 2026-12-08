<?php

namespace App\Services\Ops\Health\Http;

use App\Auth\Permission;
use App\Services\Ops\Health\Checks\CacheCheck;
use App\Services\Ops\Health\Checks\DatabaseCheck;
use App\Services\Ops\Health\HealthRunner;
use App\Services\Ops\Health\HealthStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Throwable;

/**
 * Makine tarafından okunan sağlık uçları.
 *
 *  - `GET /health`: herkese açık, YALNIZ canlılık. Veritabanı ve önbellek yanıt verirse `ok`, vermezse 503.
 *    Gövdede sürüm, zaman, yol, denetim adı gibi hiçbir ayrıntı yoktur; sızıntı yüzeyi sıfırdır.
 *  - `GET /health/detailed`: imzalı bağlantı (`ops:health --signed-url`) ya da `system_health.view` izinli
 *    oturum gerekir. Yetkisiz her istek 404 alır (ucun varlığı ele verilmez). Son denetim sonuçlarını döndürür.
 *
 * İki uç da önbelleğe alınmaz ve dizinlenmez.
 */
final class HealthController
{
    public function __construct(
        private readonly HealthRunner $runner,
        private readonly DatabaseCheck $database,
        private readonly CacheCheck $cache,
    ) {}

    public function liveness(): JsonResponse
    {
        try {
            $healthy = $this->database->run()->status !== HealthStatus::Critical
                && $this->cache->run()->status !== HealthStatus::Critical;
        } catch (Throwable) {
            $healthy = false;
        }

        return $this->json(['status' => $healthy ? 'ok' : 'unavailable'], $healthy ? 200 : 503);
    }

    public function detailed(Request $request): JsonResponse
    {
        if (! $request->hasValidSignature() && ! Gate::allows(Permission::SystemHealthView->value)) {
            abort(404);
        }

        $results = $this->runner->latest();

        if ($results->isEmpty()) {
            $results = $this->runner->run();
        }

        $summary = $this->runner->summarize($results);

        return $this->json([
            'status' => $summary->overall->value,
            'version' => (string) config('version.current'),
            'checked_at' => $results->max('checked_at')?->toIso8601String(),
            'counts' => $summary->counts,
            'checks' => $results->map(fn ($result): array => [
                'status' => $result->status->value,
                'code' => $result->message_code,
                'metrics' => $result->metrics ?? (object) [],
                'checked_at' => $result->checked_at->toIso8601String(),
            ])->all(),
        ], $summary->overall === HealthStatus::Critical ? 503 : 200);
    }

    /** @param  array<string, mixed>  $payload */
    private function json(array $payload, int $status): JsonResponse
    {
        return response()->json($payload, $status, [
            'Cache-Control' => 'no-store, private',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }
}
