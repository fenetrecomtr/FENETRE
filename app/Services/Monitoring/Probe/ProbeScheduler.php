<?php

namespace App\Services\Monitoring\Probe;

use App\Models\Monitoring\InstallationMonitor;
use App\Services\Monitoring\Core\ThresholdsResolver;
use App\Support\Monitoring\Thresholds;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Denetimi vadesi gelen izleyicileri seçer ve bir sonraki denetim zamanını planlar.
 *
 * Seçim `FOR UPDATE SKIP LOCKED` ile yapılır ve seçilenlerin `next_probe_at` değeri aynı işlemde ileri
 * alınır: eşzamanlı iki çağrı aynı izleyiciyi iki kez almaz. Aralığa %10 sapma (jitter) eklenir ki yüzlerce
 * izleyici aynı saniyede denetlenmesin.
 */
class ProbeScheduler
{
    /** Aralığa eklenen en büyük sapma yüzdesi (± yönünde). */
    private const JITTER_PERCENT = 10;

    public function __construct(private readonly ThresholdsResolver $thresholds) {}

    /**
     * Vadesi gelen izleyicileri alır ve sonraki zamanlarını yazar.
     *
     * @return Collection<int, InstallationMonitor>
     */
    public function claimDue(int $limit, ?CarbonImmutable $now = null): Collection
    {
        $now ??= CarbonImmutable::now();

        return DB::transaction(function () use ($limit, $now): Collection {
            $due = InstallationMonitor::query()
                ->where('is_enabled', true)
                ->where('probe_enabled', true)
                ->where(fn ($query) => $query->whereNull('next_probe_at')->orWhere('next_probe_at', '<=', $now))
                ->orderByRaw('next_probe_at IS NULL DESC')
                ->orderBy('next_probe_at')
                ->limit($limit)
                ->lock('for update skip locked')
                ->with('installation')
                ->get();

            foreach ($due as $monitor) {
                $interval = $this->thresholds->for($monitor)->probeIntervalSeconds;
                $monitor->forceFill(['next_probe_at' => $this->withJitter($now, $interval)])->saveQuietly();
            }

            return $due;
        });
    }

    /** Bir denetim sonrası sonraki zaman: onay bekleyen durumda kısa yeniden deneme aralığı, aksi halde normal aralık. */
    public function nextAfterProbe(Thresholds $thresholds, bool $retry, CarbonImmutable $now): CarbonImmutable
    {
        return $retry
            ? $now->addSeconds($thresholds->retryIntervalSeconds)
            : $this->withJitter($now, $thresholds->probeIntervalSeconds);
    }

    private function withJitter(CarbonImmutable $now, int $intervalSeconds): CarbonImmutable
    {
        $spread = intdiv($intervalSeconds * self::JITTER_PERCENT, 100);

        return $now->addSeconds($intervalSeconds + ($spread > 0 ? random_int(-$spread, $spread) : 0));
    }
}
