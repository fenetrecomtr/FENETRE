<?php

namespace App\Models\Monitoring;

use App\Enums\Monitoring\HealthState;
use App\Enums\Monitoring\ProbeFailure;
use App\Enums\Monitoring\StateReason;
use Carbon\CarbonImmutable;
use Database\Factories\Monitoring\StateChangeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Görünen durum değişimi kaydı: zaman çizelgesi ve kesinti süresi hesabının kaynağı. Salt-ekleme.
 *
 * @property HealthState|null $from_state
 * @property HealthState $to_state
 * @property StateReason $reason
 * @property CarbonImmutable $changed_at
 */
#[Fillable([
    'monitor_id', 'from_state', 'to_state', 'from_health', 'to_health', 'reason', 'changed_at', 'incident_id',
    'latency_ms', 'http_status', 'failure_code', 'is_confirmed',
])]
class StateChange extends Model
{
    /** @use HasFactory<StateChangeFactory> */
    use HasFactory;

    protected $table = 'monitoring_state_changes';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'from_state' => HealthState::class,
            'to_state' => HealthState::class,
            'from_health' => HealthState::class,
            'to_health' => HealthState::class,
            'reason' => StateReason::class,
            'failure_code' => ProbeFailure::class,
            'changed_at' => 'immutable_datetime',
            'is_confirmed' => 'boolean',
        ];
    }

    /** @return BelongsTo<InstallationMonitor, $this> */
    public function monitor(): BelongsTo
    {
        return $this->belongsTo(InstallationMonitor::class, 'monitor_id')->withTrashed();
    }

    /** @return BelongsTo<MonitoringIncident, $this> */
    public function incident(): BelongsTo
    {
        return $this->belongsTo(MonitoringIncident::class, 'incident_id');
    }
}
