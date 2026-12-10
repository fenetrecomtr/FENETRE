<?php

namespace App\Site\Routing;

use App\Models\Cms\Redirect;

/**
 * Yönlendirme isabet sayacı. Tek, atomik `UPDATE hits = hits + 1` ile yazılır: satır kilidi yalnız bu deyimin
 * süresince tutulur ve önbellek tablosuna (okuma + kilit + yazma) ek yük bindirmez. Sayaç ek bir birikim/boşaltma
 * adımı gerektirmez.
 */
final class RedirectHitCounter
{
    /** Bir isabeti sayar ve son isabet anını günceller. */
    public function hit(int $redirectId): void
    {
        Redirect::query()->whereKey($redirectId)->increment('hits', 1, ['last_hit_at' => now()]);
    }
}
