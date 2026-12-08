<?php

namespace App\Services\Integration\Sweeps;

use App\Models\SeoTextFile;
use App\Services\Integration\Signals\SystemSignals;
use App\Support\Seo\Enums\TextFileKey;
use App\Support\Seo\Geo\SecurityTxtExpiry;
use Carbon\CarbonImmutable;

/** security.txt `Expires` tarihi yaklaştığında ya da geçtiğinde (dosya etkinse) günde en çok bir bildirim gönderir. */
final class SecurityTxtSweep implements Sweep
{
    public function __construct(private readonly SecurityTxtExpiry $expiry, private readonly SystemSignals $signals) {}

    public function group(): SweepGroup
    {
        return SweepGroup::Daily;
    }

    public function name(): string
    {
        return 'security-txt-expiry';
    }

    public function run(CarbonImmutable $now): int
    {
        $enabled = SeoTextFile::query()->where('key', TextFileKey::Security->value)->where('is_enabled', true)->exists();

        if (! $enabled || ! $this->expiry->isDueSoon()) {
            return 0;
        }

        $expiresAt = $this->expiry->expiresAt();
        $daysLeft = $expiresAt === null ? 0 : max(0, (int) $now->diffInDays($expiresAt, false));

        $this->signals->securityTxtExpiring($expiresAt?->toDateString() ?? '', $daysLeft, 'security-txt-'.$now->toDateString());

        return 1;
    }
}
