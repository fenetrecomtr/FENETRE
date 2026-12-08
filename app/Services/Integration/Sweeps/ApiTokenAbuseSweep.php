<?php

namespace App\Services\Integration\Sweeps;

use App\Models\Api\ApiRequestLog;
use App\Models\Api\PersonalAccessToken;
use App\Services\Integration\Signals\SystemSignals;
use Carbon\CarbonImmutable;

/** Aynı IP'den kısa sürede çok sayıda reddedilen (401/403) API isteği gelirse kötüye kullanım şüphesi bildirir. */
final class ApiTokenAbuseSweep implements Sweep
{
    private const WINDOW_MINUTES = 15;

    private const MIN_ATTEMPTS = 20;

    public function __construct(private readonly SystemSignals $signals) {}

    public function group(): SweepGroup
    {
        return SweepGroup::Frequent;
    }

    public function name(): string
    {
        return 'api-token-abuse';
    }

    public function run(CarbonImmutable $now): int
    {
        $sent = 0;

        ApiRequestLog::query()
            ->where('created_at', '>=', $now->subMinutes(self::WINDOW_MINUTES))
            ->whereIn('status', [401, 403])
            ->selectRaw('ip, token_id, COUNT(*) as attempts')
            ->groupBy('ip', 'token_id')
            ->havingRaw('COUNT(*) >= ?', [self::MIN_ATTEMPTS])
            ->get()
            ->each(function (ApiRequestLog $row) use ($now, &$sent): void {
                $name = $row->token_id === null ? '-' : (string) PersonalAccessToken::query()->whereKey($row->token_id)->value('name');

                $this->signals->apiTokenAbuseSuspected($name, $row->ip, (int) $row->getAttribute('attempts'), 'api-abuse-'.hash('sha256', $row->ip.'|'.$row->token_id).'-'.$now->format('Y-m-d-H'));
                $sent++;
            });

        return $sent;
    }
}
