<?php

namespace App\Models\Monitoring;

use App\Enums\Monitoring\MaintenanceRecurrence;
use App\Models\Concerns\HasCleanTranslations;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\LogsModelActivity;
use App\Models\Concerns\TracksAuthors;
use Carbon\CarbonImmutable;
use Database\Factories\Monitoring\MaintenanceWindowFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Planlı bakım penceresi: tek seferlik ya da günlük/haftalık/aylık tekrarlayan; tüm izleyicileri ya da
 * seçili izleyicileri kapsar. `starts_at` ilk oluşumun başlangıcıdır (UTC); tekrarlar `timezone`'daki yerel
 * duvar saatini korur.
 *
 * @property MaintenanceRecurrence $recurrence
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable|null $recurrence_ends_at
 * @property int $duration_minutes
 * @property string $timezone
 * @property bool $applies_to_all
 * @property bool $suppress_notifications
 */
#[Fillable([
    'title', 'description', 'applies_to_all', 'starts_at', 'duration_minutes', 'timezone', 'recurrence',
    'recurrence_ends_at', 'suppress_notifications', 'is_public', 'public_message', 'is_active', 'cancelled_at',
])]
class MaintenanceWindow extends Model
{
    /** @use HasFactory<MaintenanceWindowFactory> */
    use HasCleanTranslations, HasFactory, HasPublicId, LogsModelActivity, SoftDeletes, TracksAuthors;

    /** Bir bakım penceresinin azami süresi (dakika, 7 gün): form doğrulaması ve tek seferlik pencere taraması tek kaynaktan okur. */
    public const MAX_DURATION_MINUTES = 10080;

    protected $table = 'monitoring_maintenance_windows';

    protected static string $activityLogName = 'monitoring';

    /** @var list<string> Günlüğe giren alanlar (açık liste). */
    protected static array $activityLogAttributes = [
        'title', 'applies_to_all', 'starts_at', 'duration_minutes', 'timezone', 'recurrence', 'recurrence_ends_at',
        'suppress_notifications', 'is_public', 'is_active', 'cancelled_at',
    ];

    /** @var list<string> */
    public array $translatable = ['public_message'];

    protected $attributes = [
        'applies_to_all' => false,
        'recurrence' => 'none',
        'suppress_notifications' => true,
        'is_public' => false,
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'recurrence' => MaintenanceRecurrence::class,
            'applies_to_all' => 'boolean',
            'suppress_notifications' => 'boolean',
            'is_public' => 'boolean',
            'is_active' => 'boolean',
            'starts_at' => 'immutable_datetime',
            'recurrence_ends_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsToMany<InstallationMonitor, $this> */
    public function monitors(): BelongsToMany
    {
        return $this->belongsToMany(
            InstallationMonitor::class,
            'monitoring_maintenance_window_monitor',
            'maintenance_window_id',
            'monitor_id',
        );
    }
}
