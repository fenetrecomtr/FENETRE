<?php

namespace App\Services\Monitoring\Status\Checks;

use App\Enums\Monitoring\HealthState;
use App\Models\Support\SupportMailbox;
use Throwable;

/** Destek: giden posta sürücüsü gerçek bir taşıyıcıya ayarlı ve destek tabloları okunabilir mi? */
final class SupportCheck implements ComponentCheck
{
    /** Teslim etmeyen (yalnız günlüğe yazan ya da bellekte tutan) posta sürücüleri. */
    private const NON_DELIVERING_MAILERS = ['log', 'array'];

    public function evaluate(): HealthState
    {
        try {
            SupportMailbox::query()->limit(1)->exists();
        } catch (Throwable) {
            return HealthState::Down;
        }

        return in_array(config('mail.default'), self::NON_DELIVERING_MAILERS, true) ? HealthState::Degraded : HealthState::Up;
    }
}
