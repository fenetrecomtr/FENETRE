<?php

namespace App\Filament\Widgets\Dashboard\Support;

use App\Models\Dashboard\DashboardDailySnapshot;
use Carbon\CarbonImmutable;

/**
 * Günlük ölçüm tarihçesinden (`dashboard_daily_snapshots`) MRR değerlerini okur. Anlık MRR her zaman canlı
 * hesaplanır; tarihçe yalnız grafik çizgisi içindir. Tutarlar ondalık metindir (float yok).
 */
final class MrrHistory
{
    /** Anahtar `dashboard:snapshot` komutunun yazdığı ölçüm adıdır. */
    private const METRIC_KEY = 'mrr';

    /**
     * Aralıktaki günlük MRR'ı para birimine göre döndürür: `[para birimi => [tarih => tutar]]`.
     *
     * @return array<string, array<string, string>>
     */
    public static function between(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $rows = DashboardDailySnapshot::query()
            ->where('metric_key', self::METRIC_KEY)
            ->where('snapshot_date', '>=', $from->toDateString())
            ->where('snapshot_date', '<', $to->toDateString())
            ->orderBy('snapshot_date')
            ->get(['snapshot_date', 'currency', 'amount']);

        $history = [];

        foreach ($rows as $row) {
            $history[$row->currency][$row->snapshot_date->toDateString()] = (string) $row->amount;
        }

        return $history;
    }

    /**
     * Verilen gün ya da ondan önceki en son kayıt (kayıt günleri atlayabilir); yoksa null.
     *
     * @param  array<string, string>  $days  Tarih => tutar.
     */
    public static function latestOnOrBefore(array $days, string $date): ?string
    {
        $found = null;

        foreach ($days as $day => $amount) {
            if ($day > $date) {
                break;
            }

            $found = $amount;
        }

        return $found;
    }
}
