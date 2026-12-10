<?php

namespace App\Filament\Resources\Comms\Support;

use App\Enums\Comms\NotificationCategory;
use App\Enums\Comms\NotificationEvent;

/**
 * Olay kataloğu üzerinden liste arama/süzme yardımcıları. Olay adları çeviri dosyasından geldiği için veritabanında
 * aranamaz; arama metni önce katalogdaki eşleşen olay anahtarlarına çevrilir, sorgu `whereIn('event', ...)` ile daralır.
 */
final class EventLookup
{
    /** @return list<string> Anahtarı ya da arayüz adı aranan metni içeren olay anahtarları */
    public static function matching(string $search): array
    {
        $needle = mb_strtolower(trim($search));

        return self::keys(fn (NotificationEvent $event): bool => str_contains(mb_strtolower($event->value), $needle)
            || str_contains(mb_strtolower($event->label()), $needle));
    }

    /** @return list<string> Kategorideki olay anahtarları */
    public static function inCategory(NotificationCategory $category): array
    {
        return self::keys(fn (NotificationEvent $event): bool => $event->spec()->category === $category);
    }

    /**
     * Süzgeçten gelen ham kategori değerine göre olay anahtarları; tanımsız değer (elle değiştirilmiş istek) boş sonuç verir.
     *
     * @return list<string>
     */
    public static function inCategoryValue(mixed $value): array
    {
        $category = NotificationCategory::tryFrom((string) $value);

        return $category === null ? [] : self::inCategory($category);
    }

    /** @return array<string, string> Kategori değeri => etiket (süzgeç seçenekleri) */
    public static function categoryOptions(): array
    {
        return collect(NotificationCategory::cases())
            ->mapWithKeys(fn (NotificationCategory $category): array => [$category->value => $category->label()])
            ->all();
    }

    /** @return array<string, string> Olay anahtarı => etiket */
    public static function eventOptions(): array
    {
        return collect(NotificationEvent::cases())
            ->mapWithKeys(fn (NotificationEvent $event): array => [$event->value => $event->label()])
            ->all();
    }

    /**
     * @param  callable(NotificationEvent): bool  $predicate
     * @return list<string>
     */
    private static function keys(callable $predicate): array
    {
        return array_values(array_map(
            fn (NotificationEvent $event): string => $event->value,
            array_filter(NotificationEvent::cases(), $predicate),
        ));
    }
}
