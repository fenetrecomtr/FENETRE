<?php

namespace App\Models\Billing\Concerns;

use App\Models\Billing\Exceptions\ImmutableRecord;

/** Finansal kayıtlar silinmez (soft delete de yoktur); düzeltme iptal/kredi notu/ters kayıtla yapılır. */
trait PreventsDeletion
{
    protected static function bootPreventsDeletion(): void
    {
        static::deleting(function ($model): void {
            throw ImmutableRecord::deletion($model);
        });
    }
}
