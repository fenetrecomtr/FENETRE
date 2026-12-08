<?php

namespace App\Models\Billing\Concerns;

use App\Models\Billing\Exceptions\ImmutableRecord;

/** Salt-ekleme kayıt: oluşturulabilir, ama güncellenemez ve silinemez. */
trait AppendOnly
{
    use PreventsDeletion;

    protected static function bootAppendOnly(): void
    {
        static::updating(function ($model): void {
            throw ImmutableRecord::update($model);
        });
    }
}
