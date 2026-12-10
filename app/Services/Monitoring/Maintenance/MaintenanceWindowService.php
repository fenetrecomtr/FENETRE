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
use Illuminate\Support\Facades\DB;

/**
 * Bakım pencerelerini sorgular: bir izleyici şu an bakımda mı, bildirimler susturulmalı mı, belirli bir
 * aralıkta hangi bakım süreleri var (SLA paydasından düşmek için). Takvim hesabı `MaintenanceCalendar`'dadır.
 */
class MaintenanceWindowService
{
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

    /**
     * Devam eden tek seferlik pencereyi erken bitirir: süre geçen zamana (en az 1 dakika) kısaltılır, kayıt silinmez.
     */
    public function endNow(MaintenanceWindow $window, ?User $by = null, ?CarbonImmutable $at = null): MaintenanceWindow
    {
        $at ??= now()->toImmutable();

        $window->forceFill([
            'duration_minutes' => max(1, (int) ceil($window->starts_at->diffInSeconds($at) / 60)),
            'updated_by' => $by?->getKey() ?? $window->updated_by,
        ])->save();

        return $window;
    }

    /**
     * Pencerenin kopyasını (aynı kapsam ve ayar) yarın başlayan yeni bir kayıt olarak oluşturur; kayıt ve kapsam
     * tek işlemde yazılır. Tekrar bitişi varsa yeni başlangıca göre aynı aralıkta kaydırılır, böylece bitiş
     * başlangıçtan önceye düşmez. Halka açık yayın ayrı izne (incidents.publish) bağlı olduğundan kopya yayımsız başlar.
     *
     * @param  string  $title  Kopyanın başlığı (çeviri çağıran tarafta yapılır)
     */
    public function duplicate(MaintenanceWindow $window, string $title, ?User $by = null, ?CarbonImmutable $at = null): MaintenanceWindow
    {
        return DB::transaction(function () use ($window, $title, $at): MaintenanceWindow {
            $start = $at ?? now()->toImmutable()->addDay();

            $copy = $window->replicate(['public_id', 'cancelled_at', 'created_by', 'updated_by']);
            $copy->title = $title;
            $copy->is_active = true;
            $copy->is_public = false;
            $copy->public_message = null;
            $copy->starts_at = $start;

            if ($window->recurrence_ends_at !== null) {
                $copy->recurrence_ends_at = $start->addSeconds((int) $window->starts_at->diffInSeconds($window->recurrence_ends_at, false));
            }

            $copy->save();
            $copy->monitors()->sync($window->monitors->modelKeys());

            return $copy;
        });
    }

    /**
     * Verilen aralık ve kapsamla kesişen başka pencere sayısı (tekrarlayan pencerelerin gerçek gerçekleşmeleri
     * dikkate alınır). Kapsam: tüm izleyiciler ya da seçili izleyici kimlikleri.
     *
     * @param  list<int>  $monitorIds
     */
    public function overlappingCount(CarbonImmutable $from, CarbonImmutable $to, bool $appliesToAll, array $monitorIds, ?MaintenanceWindow $except = null): int
    {
        return $this->occurrences($from, $to)
            ->map(fn (MaintenanceOccurrence $occurrence): MaintenanceWindow => $occurrence->window)
            ->unique(fn (MaintenanceWindow $window): int => $window->getKey())
            ->reject(fn (MaintenanceWindow $window): bool => $except !== null && $window->is($except))
            ->filter(fn (MaintenanceWindow $window): bool => $window->applies_to_all
                || $appliesToAll
                || $window->monitors->pluck('id')->intersect($monitorIds)->isNotEmpty())
            ->count();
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
        $lookback = $from->subMinutes(MaintenanceWindow::MAX_DURATION_MINUTES);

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
