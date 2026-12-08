<?php

namespace App\Models\Concerns;

use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Modeli etkinlik günlüğüne bağlar. Model yalnızca iki statik özellik bildirir:
 *  - `$activityLogName`: günlük adı (`users`, `customers`, `catalog` ...);
 *  - `$activityLogAttributes`: günlüğe girecek alanlar (AÇIK liste; listede olmayan alan hiçbir zaman kaydedilmez).
 * İsteğe bağlı `rawActivityAttributes()`: ham değeri (ör. çeviri JSON'u) kaydedilecek alanlar.
 *
 * Sır ve kişisel alanlar ayrıca `SanitizedLogActivityAction` tarafından temizlenir/maskelenir.
 */
trait LogsModelActivity
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName(static::$activityLogName)
            ->logOnly(static::$activityLogAttributes)
            ->useAttributeRawValues(static::rawActivityAttributes())
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Ham değeriyle kaydedilecek alanlar (varsayılan: yok). Model gerekirse ezer.
     *
     * @return list<string>
     */
    protected static function rawActivityAttributes(): array
    {
        return [];
    }
}
