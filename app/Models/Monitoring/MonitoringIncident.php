<?php

namespace App\Models\Monitoring;

use App\Enums\Monitoring\HealthState;
use App\Enums\Monitoring\IncidentResolveReason;
use App\Enums\Monitoring\IncidentStatus;
use App\Enums\Monitoring\IncidentType;
use App\Enums\Monitoring\StateReason;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Factories\Monitoring\MonitoringIncidentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Bir izleyicideki (ya da bir durum sayfası bileşenindeki) sağlıksız dönem. Olay silinmez (soft delete yok); bir izleyicinin aynı anda en çok
 * bir çözülmemiş olayı olabilir (veritabanı `open_key` ile garanti eder); bileşen olayında `monitor_id` boştur.
 *
 * @property IncidentType $type
 * @property HealthState $peak_state
 * @property IncidentStatus $status
 * @property IncidentResolveReason|null $resolve_reason
 * @property StateReason|null $root_cause
 * @property CarbonImmutable $started_at
 * @property CarbonImmutable|null $acknowledged_at
 * @property CarbonImmutable|null $resolved_at
 * @property CarbonImmutable|null $last_notified_at
 */
#[Fillable([
    'monitor_id', 'component_id', 'type', 'peak_state', 'status', 'started_at', 'acknowledged_at', 'acknowledged_by', 'resolved_at',
    'resolved_by', 'resolve_reason', 'duration_seconds', 'last_notified_at', 'last_notified_state',
    'notification_count', 'root_cause', 'is_public', 'postmortem',
])]
class MonitoringIncident extends Model
{
    /** @use HasFactory<MonitoringIncidentFactory> */
    use HasFactory, HasPublicId, LogsModelActivity, TracksAuthors;

    protected $table = 'monitoring_incidents';

    protected static string $activityLogName = 'monitoring';

    /** @var list<string> Günlüğe giren alanlar (açık liste). */
    protected static array $activityLogAttributes = ['status', 'peak_state', 'resolve_reason', 'root_cause', 'is_public', 'postmortem'];

    protected $attributes = [
        'status' => 'open',
        'notification_count' => 0,
        'is_public' => false,
    ];

    protected function casts(): array
    {
        return [
            'type' => IncidentType::class,
            'peak_state' => HealthState::class,
            'status' => IncidentStatus::class,
            'resolve_reason' => IncidentResolveReason::class,
            'root_cause' => StateReason::class,
            'started_at' => 'immutable_datetime',
            'acknowledged_at' => 'immutable_datetime',
            'resolved_at' => 'immutable_datetime',
            'last_notified_at' => 'immutable_datetime',
            'is_public' => 'boolean',
        ];
    }

    /** Olay hâlâ çözülmemiş mi? */
    public function isActive(): bool
    {
        return $this->status->isActive();
    }

    /** @return BelongsTo<InstallationMonitor, $this> */
    public function monitor(): BelongsTo
    {
        return $this->belongsTo(InstallationMonitor::class, 'monitor_id')->withTrashed();
    }

    /**
     * Durum sayfası bileşenine bağlı olay (izleyicisi yoktur).
     *
     * @return BelongsTo<Component, $this>
     */
    public function component(): BelongsTo
    {
        return $this->belongsTo(Component::class, 'component_id');
    }

    /** @return HasMany<IncidentUpdate, $this> */
    public function updates(): HasMany
    {
        return $this->hasMany(IncidentUpdate::class, 'incident_id');
    }

    /** @return BelongsTo<User, $this> */
    public function acknowledger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }

    /** @return BelongsTo<User, $this> */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
