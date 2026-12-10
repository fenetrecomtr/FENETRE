<?php

namespace App\Models\Monitoring;

use App\Enums\Monitoring\HealthState;
use App\Enums\Monitoring\MonitorSource;
use App\Enums\Monitoring\ProbeFailure;
use App\Enums\Monitoring\StateReason;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use App\Models\Installation;
use Carbon\CarbonImmutable;
use Database\Factories\Monitoring\InstallationMonitorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Bir kurulumun sağlık izleyicisi (kurulum başına tam bir tane).
 *
 * İki grup alan vardır: yöneticinin düzenlediği yapılandırma (`$fillable`) ve yalnızca izleme motorunun
 * yazdığı durum önbelleği (`state`, sayaçlar, `last_*`...). Durum önbelleği toplu atamaya KAPALIDIR; motor
 * `forceFill` ile yazar, hiçbir politika/form bu alanları düzenletmez.
 *
 * @property HealthState $state
 * @property HealthState|null $health
 * @property StateReason|null $state_reason
 * @property MonitorSource $source
 * @property ProbeFailure|null $last_failure_code
 * @property CarbonImmutable|null $state_since
 * @property CarbonImmutable|null $flapping_since
 * @property CarbonImmutable|null $last_probe_at
 * @property CarbonImmutable|null $last_probe_ok_at
 * @property CarbonImmutable|null $last_passive_at
 * @property CarbonImmutable|null $last_signal_at
 * @property CarbonImmutable|null $next_probe_at
 * @property CarbonImmutable|null $tls_expires_at
 * @property int $consecutive_failures
 * @property int $consecutive_successes
 * @property int $consecutive_slow
 * @property bool $is_enabled
 * @property bool $probe_enabled
 * @property bool $is_flapping
 * @property int|null $open_incident_id
 * @property int|null $probe_interval_seconds
 * @property int|null $probe_timeout_seconds
 * @property int|null $degraded_latency_ms
 * @property int|null $stale_after_minutes
 * @property string|null $sla_target
 */
#[Fillable([
    'installation_id', 'source', 'is_enabled', 'disabled_reason', 'probe_enabled', 'probe_url', 'probe_method',
    'expected_status', 'expected_keyword', 'probe_interval_seconds', 'probe_timeout_seconds', 'degraded_latency_ms',
    'stale_after_minutes', 'sla_target', 'notifications_enabled',
])]
class InstallationMonitor extends Model
{
    /** @use HasFactory<InstallationMonitorFactory> */
    use HasFactory, HasPublicId, LogsModelActivity, SoftDeletes, TracksAuthors;

    protected $table = 'monitoring_monitors';

    protected static string $activityLogName = 'monitoring';

    /** @var list<string> Günlüğe yalnızca yapılandırma alanları girer; durum önbelleği gürültü olur. */
    protected static array $activityLogAttributes = [
        'is_enabled', 'disabled_reason', 'probe_enabled', 'probe_url', 'probe_method', 'expected_status',
        'expected_keyword', 'probe_interval_seconds', 'probe_timeout_seconds', 'degraded_latency_ms',
        'stale_after_minutes', 'sla_target', 'notifications_enabled',
    ];

    protected $attributes = [
        'state' => 'pending',
        'source' => 'manual',
        'is_enabled' => true,
        'probe_enabled' => true,
        'probe_method' => 'GET',
        'expected_status' => '200-299',
        'notifications_enabled' => true,
    ];

    protected function casts(): array
    {
        return [
            'source' => MonitorSource::class,
            'state' => HealthState::class,
            'health' => HealthState::class,
            'state_reason' => StateReason::class,
            'last_failure_code' => ProbeFailure::class,
            'sla_target' => 'decimal:3',
            'is_enabled' => 'boolean',
            'probe_enabled' => 'boolean',
            'notifications_enabled' => 'boolean',
            'is_flapping' => 'boolean',
            'state_since' => 'immutable_datetime',
            'flapping_since' => 'immutable_datetime',
            'last_probe_at' => 'immutable_datetime',
            'last_probe_ok_at' => 'immutable_datetime',
            'last_passive_at' => 'immutable_datetime',
            'last_signal_at' => 'immutable_datetime',
            'next_probe_at' => 'immutable_datetime',
            'tls_expires_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Installation, $this> */
    public function installation(): BelongsTo
    {
        return $this->belongsTo(Installation::class)->withTrashed();
    }

    /** @return HasMany<ProbeResult, $this> */
    public function probeResults(): HasMany
    {
        return $this->hasMany(ProbeResult::class, 'monitor_id');
    }

    /** @return HasMany<StateChange, $this> */
    public function stateChanges(): HasMany
    {
        return $this->hasMany(StateChange::class, 'monitor_id');
    }

    /** @return HasMany<MonitoringIncident, $this> */
    public function incidents(): HasMany
    {
        return $this->hasMany(MonitoringIncident::class, 'monitor_id');
    }

    /** @return BelongsTo<MonitoringIncident, $this> */
    public function openIncident(): BelongsTo
    {
        return $this->belongsTo(MonitoringIncident::class, 'open_incident_id');
    }

    /** @return HasMany<Rollup, $this> */
    public function rollups(): HasMany
    {
        return $this->hasMany(Rollup::class, 'monitor_id');
    }

    /** @return BelongsToMany<MaintenanceWindow, $this> */
    public function maintenanceWindows(): BelongsToMany
    {
        return $this->belongsToMany(
            MaintenanceWindow::class,
            'monitoring_maintenance_window_monitor',
            'monitor_id',
            'maintenance_window_id',
        );
    }
}
