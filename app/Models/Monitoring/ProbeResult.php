<?php

namespace App\Models\Monitoring;

use App\Enums\Monitoring\ProbeFailure;
use App\Enums\Monitoring\ProbeOutcome;
use Carbon\CarbonImmutable;
use Database\Factories\Monitoring\ProbeResultFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tek bir ham denetim sonucu. Salt-ekleme: güncellenmez; süresi dolunca saatlik/günlük özete dönüştürülüp silinir.
 *
 * @property ProbeOutcome $outcome
 * @property ProbeFailure|null $failure_code
 * @property CarbonImmutable $checked_at
 */
#[Fillable([
    'monitor_id', 'checked_at', 'outcome', 'failure_code', 'http_status', 'latency_ms', 'ttfb_ms', 'dns_ms',
    'connect_ms', 'tls_ms', 'resolved_ip', 'in_maintenance', 'is_retry', 'node',
])]
class ProbeResult extends Model
{
    /** @use HasFactory<ProbeResultFactory> */
    use HasFactory;

    protected $table = 'monitoring_probe_results';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'outcome' => ProbeOutcome::class,
            'failure_code' => ProbeFailure::class,
            'checked_at' => 'immutable_datetime',
            'in_maintenance' => 'boolean',
            'is_retry' => 'boolean',
        ];
    }

    /** @return BelongsTo<InstallationMonitor, $this> */
    public function monitor(): BelongsTo
    {
        return $this->belongsTo(InstallationMonitor::class, 'monitor_id')->withTrashed();
    }
}
