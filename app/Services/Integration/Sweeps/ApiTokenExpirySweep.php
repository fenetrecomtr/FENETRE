<?php

namespace App\Services\Integration\Sweeps;

use App\Models\Api\PersonalAccessToken;
use App\Models\User;
use App\Services\Integration\Signals\SystemSignals;
use Carbon\CarbonImmutable;

/** Etkin API jetonlarının bitişine 7/3/1 gün kala jeton sahibine hatırlatma gönderir. */
final class ApiTokenExpirySweep implements Sweep
{
    public const THRESHOLDS = [1, 3, 7];

    public function __construct(private readonly SystemSignals $signals) {}

    public function group(): SweepGroup
    {
        return SweepGroup::Daily;
    }

    public function name(): string
    {
        return 'api-token-expiry';
    }

    public function run(CarbonImmutable $now): int
    {
        $sent = 0;

        PersonalAccessToken::query()
            ->with('tokenable')
            ->whereNull('revoked_at')
            ->whereBetween('expires_at', [$now, $now->addDays(max(self::THRESHOLDS))])
            ->each(function (PersonalAccessToken $token) use ($now, &$sent): void {
                $owner = $token->tokenable;

                if (! $owner instanceof User) {
                    return;
                }

                $daysLeft = (int) ceil($now->diffInHours($token->expires_at, true) / 24);
                $bucket = collect(self::THRESHOLDS)->first(fn (int $threshold): bool => $daysLeft <= $threshold, max(self::THRESHOLDS));

                $this->signals->apiTokenExpiring($token, $owner, $daysLeft, $bucket);
                $sent++;
            });

        return $sent;
    }
}
