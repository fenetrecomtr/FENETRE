<?php

namespace App\Services\Support\Reports;

use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;

/** Rapor sayfası süzgeç durumunu (tarih aralığı, kuyruk) `ReportFilter`'a çevirir; boşsa son 30 gün. */
final class ReportFilterFactory
{
    public const DEFAULT_DAYS = 30;

    /** @param  array<string, mixed>|null  $state */
    public static function fromState(?array $state): ReportFilter
    {
        $from = self::date($state['from'] ?? null) ?? CarbonImmutable::now()->subDays(self::DEFAULT_DAYS - 1);
        $until = self::date($state['until'] ?? null) ?? CarbonImmutable::now();
        $queue = $state['queue_id'] ?? null;

        return new ReportFilter($from, $until, filled($queue) ? (int) $queue : null);
    }

    /** Geçersiz ya da metin olmayan değer null döner (varsayılan aralığa düşülür); süzgeç durumu 500 üretmez. */
    private static function date(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value);
        } catch (InvalidFormatException) {
            return null;
        }
    }
}
