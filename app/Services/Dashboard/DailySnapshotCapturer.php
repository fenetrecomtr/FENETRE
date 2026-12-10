<?php

namespace App\Services\Dashboard;

use App\Contracts\Dashboard\CustomerMetrics;
use App\Contracts\Dashboard\LicenseMetrics;
use App\Contracts\Dashboard\RevenueMetrics;
use App\Contracts\Dashboard\SupportMetrics;
use App\Models\Dashboard\DashboardDailySnapshot;
use App\Support\Dashboard\DashboardFilter;
use App\Support\Dashboard\DashboardRangePreset;
use App\Support\Money;
use Carbon\CarbonImmutable;

/**
 * Günlük ölçüm tarihçesini yazar (MRR, etkin lisans, toplam müşteri, açık bilet). Yazım idempotenttir: aynı gün ve
 * ölçüm için ikinci çalışma satır eklemez ve mevcut satırı DEĞİŞTİRMEZ (geçmiş sonradan düzeltilmez).
 * Kaynağı okunamayan ("veri yok") ölçümler atlanır; sıfır gerçek bir ölçümdür ve yazılır.
 */
final class DailySnapshotCapturer
{
    public function __construct(
        private readonly CustomerMetrics $customers,
        private readonly LicenseMetrics $licenses,
        private readonly RevenueMetrics $revenue,
        private readonly SupportMetrics $support,
    ) {}

    /**
     * Şimdiki ölçümleri bugünün satırları olarak yazar. Ölçüm kaynakları geçmişe dönük hesap sunmadığı için tarih
     * verilemez: geçmiş güne bugünün değerini yazmak tarihçeyi kalıcı olarak bozar.
     *
     * @return int Bu çalışmada yeni yazılan satır sayısı.
     */
    public function capture(): int
    {
        $date = CarbonImmutable::now();
        $written = 0;

        $mrr = $this->revenue->mrr(DashboardFilter::forPreset(DashboardRangePreset::Last30Days));

        if (! $mrr->isUnavailable()) {
            /** @var array<string, Money> $totals */
            $totals = $mrr->valueOr([]);

            foreach ($totals as $currency => $money) {
                $written += $this->write($date, 'mrr', $currency, $money->amount, null);
            }
        }

        foreach ([
            'active_licenses' => $this->licenses->activeCount(),
            'customers_total' => $this->customers->total(),
            'open_tickets' => $this->support->openCount(),
        ] as $metric => $result) {
            if (! $result->isUnavailable()) {
                $written += $this->write($date, $metric, DashboardDailySnapshot::NO_CURRENCY, null, (int) $result->valueOr(0));
            }
        }

        return $written;
    }

    private function write(CarbonImmutable $date, string $metric, string $currency, ?string $amount, ?int $count): int
    {
        $snapshot = DashboardDailySnapshot::query()->firstOrCreate(
            ['snapshot_date' => $date->toDateString(), 'metric_key' => $metric, 'currency' => $currency],
            ['amount' => $amount, 'count' => $count, 'captured_at' => now()],
        );

        return $snapshot->wasRecentlyCreated ? 1 : 0;
    }
}
