<?php

namespace App\Support\Activity;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Actions\LogActivityAction;
use Spatie\Activitylog\Models\Activity;

/**
 * Etkinlik günlüğüne yazılan HER kaydın tek geçiş noktası: kayıt veritabanına gitmeden önce
 *  1. sır alanları (parola, MFA sırları, anahtarlar ...) tüm iç içe düzeylerden silinir;
 *  2. günlük adına göre kişisel alanlar değer yerine `MASK` işaretiyle kaydedilir;
 *  3. uzun metinler kırpılır.
 * Böylece hiçbir model, dinleyici veya komut sır/kişisel veri sızdıramaz; kurallar `config/security.php` içindedir.
 */
class SanitizedLogActivityAction extends LogActivityAction
{
    /** Maskelenmiş (değeri saklanmayan) alanın günlükteki işareti; arayüz bunu çevrilmiş metne çevirir. */
    public const MASK = '[masked]';

    protected function transformChanges(Model $activity): void
    {
        if (! $activity instanceof Activity) {
            return;
        }

        $masked = array_values(array_filter((array) config('security.activity.masked_attributes.'.$activity->log_name, []), is_string(...)));

        foreach (['attribute_changes', 'properties'] as $column) {
            $value = $activity->{$column};

            if ($value !== null && $value->isNotEmpty()) {
                $activity->{$column} = collect($this->sanitize($value->all(), $masked));
            }
        }
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @param  list<string>  $masked
     * @return array<array-key, mixed>
     */
    private function sanitize(array $data, array $masked): array
    {
        $forbidden = (array) config('security.activity.forbidden_attributes');
        $limit = (int) config('security.activity.value_limit');
        $clean = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && in_array($key, $forbidden, true)) {
                continue;
            }

            $clean[$key] = match (true) {
                is_string($key) && in_array($key, $masked, true) => $value === null ? null : self::MASK,
                is_array($value) => $this->sanitize($value, $masked),
                is_string($value) => mb_strlen($value) > $limit ? mb_substr($value, 0, $limit).'…' : $value,
                default => $value,
            };
        }

        return $clean;
    }
}
