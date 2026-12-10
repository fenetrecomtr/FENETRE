<?php

namespace App\Services\Monitoring\Engine;

use App\Enums\Monitoring\ProbeOutcome;
use App\Events\Monitoring\GlobalOutageSuspected;
use App\Services\Monitoring\Probe\ProbeResultDto;
use App\Settings\MonitoringSettings;
use Illuminate\Support\Facades\Cache;

/**
 * Global kesinti freni: aynı turda izleyicilerin büyük çoğunluğu başarısızsa sorun büyük olasılıkla bizim
 * çıkışımızdadır (DNS/ağ). Böyle bir turun sonuçları yok sayılır; kurulumlar toplu olarak "kapalı" ilan edilmez.
 * Fren art arda `MAX_STREAK` turdan uzun sürerse bırakılır (gerçek bir toplu kesinti olabilir).
 */
class GlobalOutageGuard
{
    public const MAX_STREAK = 5;

    private const STREAK_KEY = 'monitoring:outage:streak';

    private const STREAK_TTL_MINUTES = 10;

    /** Tur sayaçlarının ömrü (dakika): tur bittikten sonra kısa süre kalır. */
    private const ROUND_TTL_MINUTES = 15;

    public function __construct(private readonly MonitoringSettings $settings) {}

    /**
     * Tur şüpheli mi? Saf karar: yeterli sayıda sonuç var ve başarısızlık oranı eşiğin üstünde.
     *
     * @param  list<ProbeResultDto>  $cycle
     */
    public function assess(array $cycle): bool
    {
        $total = count($cycle);

        if ($total < $this->settings->global_outage_min_monitors) {
            return false;
        }

        $failed = count(array_filter($cycle, fn (ProbeResultDto $result): bool => $result->outcome === ProbeOutcome::Fail));

        return $failed * 100 >= $this->settings->global_outage_ratio_percent * $total;
    }

    /**
     * Tur bazlı karar: tüm grupların sonuçları turun ortak sayaçlarında birikir ve karar birikmiş sayılarla verilir
     * (plan M7: tek bir 10'luk grubun değil, turdaki tüm izleyicilerin oranı). Seri sayacı tur başına bir kez artar,
     * yani `MAX_STREAK` partiyi değil art arda turu (dakikayı) sayar. Şüpheli bir turun sonraki grupları da yok sayılır.
     *
     * @param  int  $round  Tur kimliği (gönderim zamanı)
     * @param  list<ProbeResultDto>  $batch  Bu grubun sonuçları
     * @param  int  $roundSize  Turdaki toplam izleyici sayısı
     * @param  int  $deferred  Bu grupta bütçe nedeniyle sonraki tura bırakılan izleyici sayısı (tur tamamlanmışlığına sayılır)
     */
    public function shouldIgnoreRound(int $round, array $batch, int $roundSize, int $deferred = 0): bool
    {
        $prefix = 'monitoring:outage:round:'.$round;
        $ttl = now()->addMinutes(self::ROUND_TTL_MINUTES);

        Cache::add($prefix.':total', 0, $ttl);
        Cache::add($prefix.':failed', 0, $ttl);
        Cache::add($prefix.':deferred', 0, $ttl);

        $total = (int) Cache::increment($prefix.':total', count($batch));
        $deferredTotal = $deferred > 0 ? (int) Cache::increment($prefix.':deferred', $deferred) : (int) Cache::get($prefix.':deferred', 0);
        $failed = (int) Cache::increment($prefix.':failed', count(array_filter($batch, fn (ProbeResultDto $result): bool => $result->outcome === ProbeOutcome::Fail)));

        $suspect = $total >= $this->settings->global_outage_min_monitors
            && $failed * 100 >= $this->settings->global_outage_ratio_percent * $total;

        if (! $suspect) {
            if (Cache::has($prefix.':ignored')) {
                return (bool) Cache::get($prefix.':ignored');
            }

            // Tur temiz bitti (ertelenenler de turun parçasıdır): art arda sayacı sıfırlanır.
            if ($total + $deferredTotal >= $roundSize) {
                Cache::forget(self::STREAK_KEY);
            }

            return false;
        }

        // Turun şüpheli ilan edilişi bir kez sayılır; sonraki gruplar aynı kararı alır.
        if (Cache::add($prefix.':counted', true, $ttl)) {
            Cache::add(self::STREAK_KEY, 0, now()->addMinutes(self::STREAK_TTL_MINUTES));
            $streak = (int) Cache::increment(self::STREAK_KEY);
            Cache::put(self::STREAK_KEY, $streak, now()->addMinutes(self::STREAK_TTL_MINUTES));
            Cache::put($prefix.':ignored', $streak <= self::MAX_STREAK, $ttl);

            if ($streak === 1) {
                GlobalOutageSuspected::dispatch($failed, $total, $streak);
            }
        }

        return (bool) Cache::get($prefix.':ignored', true);
    }

    /**
     * Tek grup için eski davranış (tek parti = tek tur); üretim yolu `shouldIgnoreRound`'dur, bu yöntemi yalnız testler kullanır. Şüpheli turlarda
     * art arda sayacı tutar, ilk şüphede olay yayınlar ve sayaç `MAX_STREAK`'ı aşınca freni bırakır.
     *
     * @param  list<ProbeResultDto>  $cycle
     */
    public function shouldIgnore(array $cycle): bool
    {
        if (! $this->assess($cycle)) {
            Cache::forget(self::STREAK_KEY);

            return false;
        }

        $streak = (int) Cache::get(self::STREAK_KEY, 0) + 1;
        Cache::put(self::STREAK_KEY, $streak, now()->addMinutes(self::STREAK_TTL_MINUTES));

        if ($streak === 1) {
            GlobalOutageSuspected::dispatch(
                count(array_filter($cycle, fn (ProbeResultDto $result): bool => $result->outcome === ProbeOutcome::Fail)),
                count($cycle),
                $streak,
            );
        }

        return $streak <= self::MAX_STREAK;
    }
}
