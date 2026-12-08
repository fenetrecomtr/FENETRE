<?php

namespace App\Support\Monitoring;

use App\Enums\Monitoring\ProbeOutcome;
use InvalidArgumentException;

/**
 * Durum makinesinin eşikleri: değişmez ve doğrulanmış değer nesnesi. Değerlerin kaynağı (izleyici
 * geçersiz kılması > ayar > varsayılan) `ThresholdsResolver`'dadır; bu sınıf yalnızca tutarlılığı garanti eder.
 * Sınır dışı veya birbiriyle çelişen değer (ör. dalgalanma başlangıcı <= bitişi) kurulamaz.
 */
final readonly class Thresholds
{
    /** Aralıklı hata ve düzelme değerlendirmesinde bakılan son sonuç sayısı. */
    public const RECENT_WINDOW = 10;

    /** Yavaşlayan durumdan çıkış için gereken ardışık iyi sonuç sayısı. */
    public const RECOVERY_SUCCESSES = 3;

    /** Düzelme için gecikmenin eşiğin yüzde kaçının altında olması gerektiği (histerezis). */
    public const RECOVERY_LATENCY_PERCENT = 80;

    public function __construct(
        public int $probeIntervalSeconds = 60,
        public int $retryIntervalSeconds = 20,
        public int $probeTimeoutSeconds = 10,
        public int $downAfterFailures = 3,
        public int $upAfterSuccesses = 2,
        public int $degradedLatencyMs = 2000,
        public int $degradedSlowCount = 3,
        public int $degradedFailureRatioPercent = 20,
        public int $tlsWarnDays = 14,
        public int $tlsDegradedDays = 3,
        public int $staleProbeMultiplier = 5,
        public int $staleAfterMinutes = 2160,
        public int $lostAfterDays = 7,
        public int $flapWindow = 21,
        public int $flapStartPercent = 50,
        public int $flapStopPercent = 25,
        public int $flapMinResults = 10,
        public bool $degradedCountsAsDowntime = false,
        public string $slaTarget = '99.900',
    ) {
        self::within('probe_interval_seconds', $probeIntervalSeconds, 30, 3600);
        self::within('retry_interval_seconds', $retryIntervalSeconds, 5, 3600);
        self::within('probe_timeout_seconds', $probeTimeoutSeconds, 1, 60);
        self::within('down_after_failures', $downAfterFailures, 1, 10);
        self::within('up_after_successes', $upAfterSuccesses, 1, 10);
        self::within('degraded_latency_ms', $degradedLatencyMs, 100, 60000);
        self::within('degraded_slow_count', $degradedSlowCount, 1, 10);
        self::within('degraded_failure_ratio_percent', $degradedFailureRatioPercent, 1, 100);
        self::within('tls_degraded_days', $tlsDegradedDays, 0, 90);
        self::within('tls_warn_days', $tlsWarnDays, 0, 365);
        self::within('stale_probe_multiplier', $staleProbeMultiplier, 2, 100);
        self::within('stale_after_minutes', $staleAfterMinutes, 5, 100000);
        self::within('lost_after_days', $lostAfterDays, 1, 365);
        self::within('flap_window', $flapWindow, 5, 50);
        self::within('flap_start_percent', $flapStartPercent, 1, 100);
        self::within('flap_stop_percent', $flapStopPercent, 0, 99);
        self::within('flap_min_results', $flapMinResults, 3, $flapWindow);

        if ($retryIntervalSeconds >= $probeIntervalSeconds) {
            throw new InvalidArgumentException('retry_interval_seconds must be shorter than probe_interval_seconds.');
        }

        if ($flapStartPercent <= $flapStopPercent) {
            throw new InvalidArgumentException('flap_start_percent must be greater than flap_stop_percent.');
        }

        if ($tlsWarnDays < $tlsDegradedDays) {
            throw new InvalidArgumentException('tls_warn_days must not be smaller than tls_degraded_days.');
        }

        if (preg_match('/^(100(\.0+)?|\d{1,2}(\.\d+)?)$/', $slaTarget) !== 1) {
            throw new InvalidArgumentException('sla_target must be a decimal percentage between 0 and 100.');
        }
    }

    /** Başarılı bir yanıtın gecikmesine göre `ok` veya `slow` sonucunu verir. */
    public function classify(int $latencyMs): ProbeOutcome
    {
        return $latencyMs > $this->degradedLatencyMs ? ProbeOutcome::Slow : ProbeOutcome::Ok;
    }

    /** Aralıklı hata sayılması için son pencerede gereken en az başarısızlık sayısı. */
    public function intermittentFailureCount(): int
    {
        return max(1, intdiv(self::RECENT_WINDOW * $this->degradedFailureRatioPercent + 99, 100));
    }

    /** Probe açık izleyicide sinyalsizlik sınırı (saniye): `max(çarpan x aralık, 10 dk)`. */
    public function probeStaleSeconds(): int
    {
        return max($this->staleProbeMultiplier * $this->probeIntervalSeconds, 600);
    }

    /** Yalnız pasif sinyal bekleyen izleyicide sinyalsizlik sınırı (saniye). */
    public function passiveStaleSeconds(): int
    {
        return $this->staleAfterMinutes * 60;
    }

    private static function within(string $name, int $value, int $min, int $max): void
    {
        if ($value < $min || $value > $max) {
            throw new InvalidArgumentException("{$name} must be between {$min} and {$max}, {$value} given.");
        }
    }
}
