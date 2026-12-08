<?php

namespace App\Services\Billing\Subscriptions;

use App\Models\Billing\SubscriptionItem;
use App\Models\Plan;

/**
 * Plan değişikliğinin hiçbir şey yazmadan hesaplanmış sonucu. `upgrade`: fark hemen ödenir; `revert`: planlanmış
 * değişiklikten vazgeçilip yürürlükteki planda kalınır; ikisi de değilse yeni plan dönem sonunda başlar.
 */
final readonly class PlanChangePreview
{
    public function __construct(
        public SubscriptionItem $current,
        public Plan $plan,
        public string $price,
        public string $difference,
        public bool $upgrade,
        public bool $revert,
    ) {}
}
