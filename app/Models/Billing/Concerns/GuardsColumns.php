<?php

namespace App\Models\Billing\Concerns;

use App\Models\Billing\Exceptions\ImmutableRecord;

/**
 * Kaydın o anki durumunda kilitli sütunların değiştirilmesini engeller.
 * Model `lockedColumns()` ile kilitli sütunları bildirir; kilit kaydın özgün (veritabanındaki) durumuna göre belirlenir.
 */
trait GuardsColumns
{
    /** @return list<string> Mevcut durumda değiştirilemeyecek sütunlar. */
    abstract protected function lockedColumns(): array;

    protected static function bootGuardsColumns(): void
    {
        static::updating(function (self $model): void {
            $violations = array_values(array_intersect(array_keys($model->getDirty()), $model->lockedColumns()));

            if ($violations !== []) {
                throw ImmutableRecord::columns($model, $violations);
            }
        });
    }
}
