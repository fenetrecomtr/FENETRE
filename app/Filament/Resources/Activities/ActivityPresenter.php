<?php

namespace App\Filament\Resources\Activities;

use App\Support\Activity\SanitizedLogActivityAction;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Lang;
use Spatie\Activitylog\Models\Activity;

/** Etkinlik günlüğü ekranlarının ortak gösterim kuralları: çevrilmiş adlar ve değişiklik ayrıştırma. */
final class ActivityPresenter
{
    /** Günlük adının çevrilmiş etiketi; bilinmeyen ad olduğu gibi gösterilir. */
    public static function logName(?string $name): string
    {
        return self::translate('activity.logs.', $name ?? 'default');
    }

    /** Olay/açıklama adının çevrilmiş etiketi (`created`, `login`, `role_changed` ...). */
    public static function event(?string $event): string
    {
        return self::translate('activity.events.', $event ?? '—');
    }

    /**
     * Çevrilmiş etiketi aranan metni içeren olay anahtarları; ekranda görünen metinle ham anahtar araması eşleşsin diye.
     *
     * @return list<string>
     */
    public static function eventKeysMatching(string $search): array
    {
        $labels = Lang::get('activity.events');

        if (! is_array($labels)) {
            return [];
        }

        return array_keys(array_filter($labels, fn (mixed $label): bool => is_string($label) && mb_stripos($label, $search) !== false));
    }

    /** Konu türünün kısa adı (`App\Models\Customer` -> `Customer`). */
    public static function subjectType(string $type): string
    {
        return class_basename($type);
    }

    /** "Tür #kimlik" biçiminde konu; konu silinmişse "silinmiş kayıt". */
    public static function subject(Activity $activity): string
    {
        if ($activity->subject_type === null) {
            return '';
        }

        $label = self::subjectType($activity->subject_type);
        $subject = $activity->subject;

        if ($subject === null) {
            return $label.' ('.__('activity.subject_deleted').')';
        }

        $title = $subject->getAttribute('name') ?? $subject->getAttribute('title');

        return $label.($title ? ': '.$title : ' #'.$activity->subject_id);
    }

    /**
     * Değişen alan adları.
     *
     * @return Collection<int, string>
     */
    public static function changedFields(Activity $activity): Collection
    {
        $changes = $activity->attribute_changes;

        return collect(array_keys(($changes['attributes'] ?? []) + ($changes['old'] ?? [])))->values();
    }

    /**
     * "Önce / Sonra" satırları: alan => [önce, sonra]. Değerler gösterim için metne çevrilir.
     *
     * @return array<string, array{old: string, new: string}>
     */
    public static function diff(Activity $activity): array
    {
        $changes = $activity->attribute_changes;
        $old = $changes['old'] ?? [];
        $new = $changes['attributes'] ?? [];

        return self::changedFields($activity)
            ->mapWithKeys(fn (string $field): array => [$field => [
                'old' => self::display($old[$field] ?? null),
                'new' => self::display($new[$field] ?? null),
            ]])
            ->all();
    }

    /** Değeri gösterim metnine çevirir; maskelenmiş değer çevrilmiş "maskelendi" olur. */
    public static function display(mixed $value): string
    {
        return match (true) {
            $value === null => '—',
            $value === SanitizedLogActivityAction::MASK => __('activity.masked'),
            is_bool($value) => $value ? __('activity.yes') : __('activity.no'),
            is_array($value) => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '',
            default => (string) $value,
        };
    }

    private static function translate(string $prefix, string $name): string
    {
        return Lang::has($prefix.$name) ? __($prefix.$name) : $name;
    }
}
