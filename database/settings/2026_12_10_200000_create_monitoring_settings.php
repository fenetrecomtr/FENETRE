<?php

use Illuminate\Support\Facades\DB;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $defaults = [
            'enabled' => true,
            'default_probe_path' => '/up',
            'probe_interval_seconds' => 60,
            'retry_interval_seconds' => 20,
            'probe_timeout_seconds' => 10,
            'allow_http_probes' => false,
            'down_after_failures' => 3,
            'up_after_successes' => 2,
            'degraded_latency_ms' => 2000,
            'degraded_slow_count' => 3,
            'degraded_failure_ratio_percent' => 20,
            'tls_warn_days' => 14,
            'tls_degraded_days' => 3,
            'stale_probe_multiplier' => 5,
            'stale_after_minutes' => 2160,
            'lost_after_days' => 7,
            'flap_window' => 21,
            'flap_start_percent' => 50,
            'flap_stop_percent' => 25,
            'flap_min_results' => 10,
            'reminder_minutes' => 60,
            'storm_threshold' => 10,
            'storm_window_minutes' => 5,
            'global_outage_ratio_percent' => 60,
            'global_outage_min_monitors' => 5,
            'raw_retention_days' => 7,
            'hourly_retention_days' => 90,
            'daily_retention_days' => 800,
            'default_sla_target' => '99.900',
            'degraded_counts_as_downtime' => false,
            'public_status_enabled' => false,
        ];

        foreach ($defaults as $name => $value) {
            $this->migrator->add('monitoring.'.$name, $value);
        }
    }

    public function down(): void
    {
        // Grubun tüm kayıtları kaldırılır; yeniden migrate temiz başlar.
        DB::table('settings')->where('group', 'monitoring')->delete();
    }
};
