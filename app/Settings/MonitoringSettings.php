<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * İzleme eşikleri ve saklama süreleri. Operasyonel değerler panelden değişir; altyapı/güvenlik değerleri
 * `config/monitoring.php` içindedir. Bir izleyicide aynı değerin geçersiz kılması varsa o önceliklidir.
 */
class MonitoringSettings extends Settings
{
    public bool $enabled;

    // Aktif denetim.
    public string $default_probe_path;

    public int $probe_interval_seconds;

    public int $retry_interval_seconds;

    public int $probe_timeout_seconds;

    public bool $allow_http_probes;

    // Durum geçişi (histerezis): kapanmak için ardışık hata, açılmak için ardışık başarı.
    public int $down_after_failures;

    public int $up_after_successes;

    // Yavaşlayan.
    public int $degraded_latency_ms;

    public int $degraded_slow_count;

    public int $degraded_failure_ratio_percent;

    public int $tls_warn_days;

    public int $tls_degraded_days;

    // Bayat.
    public int $stale_probe_multiplier;

    public int $stale_after_minutes;

    public int $lost_after_days;

    // Dalgalı.
    public int $flap_window;

    public int $flap_start_percent;

    public int $flap_stop_percent;

    public int $flap_min_results;

    // Bildirim.
    public int $reminder_minutes;

    public int $storm_threshold;

    public int $storm_window_minutes;

    public int $global_outage_ratio_percent;

    public int $global_outage_min_monitors;

    // Saklama (gün).
    public int $raw_retention_days;

    public int $hourly_retention_days;

    public int $daily_retention_days;

    // Uptime/SLA: hedef ondalık metin olarak tutulur (float kullanılmaz).
    public string $default_sla_target;

    public bool $degraded_counts_as_downtime;

    public bool $public_status_enabled;

    public static function group(): string
    {
        return 'monitoring';
    }
}
