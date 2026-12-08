<?php

namespace App\Services\Monitoring\Maintenance;

use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\MaintenanceWindow;
use App\Models\User;
use App\Services\Monitoring\Core\MaintenanceCalendar;
use App\Support\Monitoring\MaintenanceOccurrence;
use App\Support\Monitoring\TimeInterval;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Bakım pencerelerini sorgular: bir izleyici şu an bakımda mı, bildirimler susturulmalı mı, belirli bir
 * aralıkta hangi bakım süreleri var (SLA paydasından düşmek için). Takvim hesabı `MaintenanceCalendar`'dadır.
 */
class MaintenanceWindowService
{
    /** En uzun pencere süresi (dakika): aday seçiminde geriye bakma payı. */
    private const MAX_DURATION_MINUTES = 10080;

    public function __construct(private readonly MaintenanceCalendar $calendar) {}

    /**
     * Verilen anda sürmekte olan tüm gerçekleşmeler (tüm izleyiciler için; pencere modelleri `monitors` ile yüklü).
     *
     * @return Collection<int, MaintenanceOccurrence>
     */
    public function activeOccurrences(CarbonImmutable $at): Collection
    {
        return $this->occurrences($at, $at->addSecond())
            ->filter(fn (MaintenanceOccurrence $occurrence): bool => $occurrence->isActiveAt($at))
            ->values();
    }

    /** İzleyiciyi kapsayan ve en geç biten sürmekte olan gerçekleşme (yoksa null). */
    public function activeFor(InstallationMonitor $monitor, CarbonImmutable $at): ?MaintenanceOccurrence
    {
        return $this->activeOccurrences($at)
            ->filter(fn (MaintenanceOccurrence $occurrence): bool => $this->covers($occurrence->window, $monitor))
            ->sortByDesc(fn (MaintenanceOccurrence $occurrence): int => $occurrence->end->getTimestamp())
            ->first();
    }

    /**
     * Önceden yüklenmiş sürmekte olan gerçekleşmelerden (`activeOccurrences`) izleyiciyi kapsayan var mı? Toplu
     * taramada pencereleri her izleyici için yeniden sorgulamamak için kullanılır.
     *
     * @param  Collection<int, MaintenanceOccurrence>  $active
     */
    public function isCoveredBy(Collection $active, InstallationMonitor $monitor): bool
    {
        return $active->contains(fn (MaintenanceOccurrence $occurrence): bool => $this->covers($occurrence->window, $monitor));
    }

    public function isUnderMaintenance(InstallationMonitor $monitor, CarbonImmutable $at): bool
    {
        return $this->activeFor($monitor, $at) !== null;
    }

    /** Anda izleyiciyi kapsayan pencerelerden en az biri bildirimleri susturuyor mu? */
    public function suppressesNotifications(InstallationMonitor $monitor, CarbonImmutable $at): bool
    {
        return $this->activeOccurrences($at)->contains(
            fn (MaintenanceOccurrence $occurrence): bool => $occurrence->window->suppress_notifications
                && $this->covers($occurrence->window, $monitor),
        );
    }

    /**
     * İzleyiciyi kapsayan bakım aralıkları, verilen aralığa kırpılmış ve birleştirilmiş (SLA hesabı için).
     *
     * @return list<TimeInterval>
     */
    public function intervalsFor(InstallationMonitor $monitor, TimeInterval $range): array
    {
        $intervals = [];

        foreach ($this->occurrences($range->start, $range->end) as $occurrence) {
            $clamped = $this->covers($occurrence->window, $monitor) ? $occurrence->interval()->clampedTo($range) : null;

            if ($clamped !== null) {
                $intervals[] = $clamped;
            }
        }

        return TimeInterval::merge($intervals);
    }

    /** Pencereyi iptal eder: kayıt silinmez, `cancelled_at` yazılır ve pasifleşir. */
    public function cancel(MaintenanceWindow $window, ?User $by = null, ?CarbonImmutable $at = null): MaintenanceWindow
    {
        $window->forceFill([
            'is_active' => false,
            'cancelled_at' => $at ?? now()->toImmutable(),
            'updated_by' => $by?->getKey() ?? $window->updated_by,
        ])->save();

        return $window;
    }

    /** Pencere bu izleyiciyi kapsıyor mu? (`monitors` ilişkisi yüklü olmalıdır) */
    private function covers(MaintenanceWindow $window, InstallationMonitor $monitor): bool
    {
        return $window->applies_to_all || $window->monitors->contains('id', $monitor->getKey());
    }

    /**
     * `[from, to)` ile kesişen tüm gerçekleşmeler.
     *
     * @return Collection<int, MaintenanceOccurrence>
     */
    private function occurrences(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        $lookback = $from->subMinutes(self::MAX_DURATION_MINUTES);

        $windows = MaintenanceWindow::query()
            ->where('is_active', true)
            ->whereNull('cancelled_at')
            ->where('starts_at', '<', $to)
            ->where(fn ($query) => $query->where('recurrence', '<>', 'none')->orWhere('starts_at', '>=', $lookback))
            ->where(fn ($query) => $query->whereNull('recurrence_ends_at')->orWhere('recurrence_ends_at', '>=', $lookback))
            ->with('monitors:id')
            ->get();

        return $windows
            ->flatMap(fn (MaintenanceWindow $window): array => $this->calendar->occurrencesBetween($window, $from, $to))
            ->values();
    }
}
