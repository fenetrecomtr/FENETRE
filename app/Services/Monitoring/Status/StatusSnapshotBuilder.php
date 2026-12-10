<?php

namespace App\Services\Monitoring\Status;

use App\Enums\Monitoring\IncidentUpdateKind;
use App\Models\Monitoring\Component;
use App\Models\Monitoring\ComponentDaily;
use App\Models\Monitoring\IncidentUpdate;
use App\Models\Monitoring\MaintenanceWindow;
use App\Models\Monitoring\MonitoringIncident;
use App\Services\Monitoring\Core\MaintenanceCalendar;
use App\Services\Monitoring\Status\Data\ComponentView;
use App\Services\Monitoring\Status\Data\DayBar;
use App\Services\Monitoring\Status\Data\GroupView;
use App\Services\Monitoring\Status\Data\IncidentUpdateView;
use App\Services\Monitoring\Status\Data\IncidentView;
use App\Services\Monitoring\Status\Data\MaintenanceView;
use App\Services\Monitoring\Status\Data\StatusSnapshot;
use App\Settings\MonitoringSettings;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;

/**
 * Halka açık sayfanın içeriğini toplar. GİZLİLİK SINIRI burasıdır: yalnız `is_public` bileşenler, yayımlanmış
 * olaylar ve bakımlar okunur; kurulum, müşteri, alan adı, sürüm ya da IP bilgisi bu sınıfa hiç girmez, dolayısıyla
 * sayfaya, JSON'a ve beslemelere de çıkamaz.
 */
final class StatusSnapshotBuilder
{
    /** Çubuk grafiğin kapsadığı gün sayısı. */
    public const HISTORY_DAYS = 90;

    /** Çözülmüş olayların sayfada kalma süresi (gün). */
    public const RECENT_INCIDENT_DAYS = 14;

    /** Yaklaşan bakımlar için bakılan ileri süre (gün). */
    private const MAINTENANCE_HORIZON_DAYS = 14;

    /** Bu süreyi (saniye) aşan kesinti o günü "kesinti" günü yapar; daha azı "yavaşlama" sayılır. */
    private const OUTAGE_DAY_SECONDS = 300;

    /** Abone bildiriminde bakımın aranacağı ufuk (gün): uzak tarihli bakım da duyurulabilsin. */
    private const NOTICE_HORIZON_DAYS = 366;

    public function __construct(
        private readonly MaintenanceCalendar $calendar,
        private readonly MonitoringSettings $settings,
    ) {}

    public function build(string $locale, ?CarbonImmutable $now = null): StatusSnapshot
    {
        $now ??= CarbonImmutable::now();

        $groups = $this->groups($locale, $now);
        $incidents = $this->incidents($locale, $now);
        $maintenance = $this->maintenance($locale, $now);

        $active = array_values(array_filter($incidents, fn (IncidentView $incident): bool => $incident->isActive()));
        $recent = array_values(array_filter($incidents, fn (IncidentView $incident): bool => ! $incident->isActive()));

        return new StatusSnapshot(
            overall: $this->overall($groups, $active, $maintenance),
            groups: $groups,
            activeIncidents: $active,
            recentIncidents: $recent,
            maintenance: $maintenance,
            generatedAt: $now,
            locale: $locale,
        );
    }

    /** Tek bir yayımlanmış olay (ayrıntı sayfası); yayımlanmamışsa null. */
    public function incident(string $publicId, string $locale): ?IncidentView
    {
        $incident = MonitoringIncident::query()
            ->where('public_id', $publicId)
            ->where('is_public', true)
            ->with(['updates' => fn ($query) => $query->where('is_public', true)->orderByDesc('created_at')->orderByDesc('id')])
            ->first();

        return $incident === null ? null : $this->incidentView($incident, $locale);
    }

    /**
     * Genel durum: bileşenlerin en kötüsü; hepsi çökmüşse büyük, bir kısmı çökmüşse kısmi kesinti. Bileşenler sağlıklı
     * olsa da yayımlanmış açık olay varsa "yavaşlama", süren bakım varsa "bakımda" gösterilir.
     *
     * @param  list<GroupView>  $groups
     * @param  list<IncidentView>  $activeIncidents
     * @param  list<MaintenanceView>  $maintenance
     */
    private function overall(array $groups, array $activeIncidents, array $maintenance): PublicStatus
    {
        $statuses = array_values(collect($groups)->flatMap(fn (GroupView $group): array => array_map(fn (ComponentView $c): PublicStatus => $c->status, $group->components))->all());

        $worst = $this->worst($statuses);

        if ($worst === PublicStatus::MajorOutage && array_filter($statuses, fn (PublicStatus $s): bool => $s !== PublicStatus::MajorOutage) !== []) {
            $worst = PublicStatus::PartialOutage;
        }

        if ($worst === PublicStatus::Operational || $worst === PublicStatus::Maintenance) {
            if ($activeIncidents !== []) {
                return PublicStatus::Degraded;
            }

            if ($worst === PublicStatus::Operational && collect($maintenance)->contains(fn (MaintenanceView $m): bool => $m->active)) {
                return PublicStatus::Maintenance;
            }
        }

        return $worst;
    }

    /**
     * Durumların en kötüsü; liste boşsa "çalışıyor".
     *
     * @param  list<PublicStatus>  $statuses
     */
    private function worst(array $statuses): PublicStatus
    {
        $worst = PublicStatus::Operational;

        foreach ($statuses as $status) {
            if ($status->severity() > $worst->severity()) {
                $worst = $status;
            }
        }

        return $worst;
    }

    /** @return list<GroupView> */
    private function groups(string $locale, CarbonImmutable $now): array
    {
        $components = Component::query()->where('is_public', true)->orderBy('sort')->orderBy('id')->get();
        $daily = $this->dailyRows($components, $now);

        return array_values($components->groupBy('group_key')->map(function (Collection $members, string $key) use ($locale, $now, $daily): GroupView {
            $views = $members->map(fn (Component $component): ComponentView => $this->componentView($component, $locale, $now, $daily[$component->getKey()] ?? collect()))->all();
            $views = array_values($views);

            return new GroupView($key, $this->groupName($key, $locale), $this->worst(array_map(fn (ComponentView $view): PublicStatus => $view->status, $views)), $views);
        })->all());
    }

    /**
     * Çubuk grafiği için son günlerin sayaçları: bileşen kimliği => (gün => sayaç).
     *
     * @param  EloquentCollection<int, Component>  $components
     * @return array<int, Collection<string, ComponentDaily>>
     */
    private function dailyRows(EloquentCollection $components, CarbonImmutable $now): array
    {
        $from = $now->utc()->subDays(self::HISTORY_DAYS - 1)->toDateString();
        $byComponent = [];

        $rows = ComponentDaily::query()->whereIn('component_id', $components->modelKeys())->where('day', '>=', $from)->get();

        foreach ($rows as $row) {
            $byComponent[$row->component_id] ??= collect();
            $byComponent[$row->component_id]->put($row->day->toDateString(), $row);
        }

        return $byComponent;
    }

    /** @param  Collection<string, ComponentDaily>  $rows */
    private function componentView(Component $component, string $locale, CarbonImmutable $now, Collection $rows): ComponentView
    {
        $bars = [];
        $available = 0;
        $total = 0;

        for ($offset = self::HISTORY_DAYS - 1; $offset >= 0; $offset--) {
            $day = $now->utc()->subDays($offset)->startOfDay();
            $row = $rows->get($day->toDateString());
            $bars[] = $this->bar($day, $row);

            if ($row !== null) {
                $downtime = $row->down_seconds + ($this->settings->degraded_counts_as_downtime ? $row->degraded_seconds : 0);
                $measured = $row->up_seconds + $row->degraded_seconds + $row->down_seconds;
                $available += $measured - $downtime;
                $total += $measured;
            }
        }

        $description = $this->text($component, 'description', $locale);

        return new ComponentView(
            id: $component->public_id,
            name: $this->text($component, 'name', $locale),
            description: $description === '' ? null : $description,
            status: PublicStatus::fromHealth($component->effectiveState()),
            bars: $bars,
            uptime: $total === 0 ? null : (string) BigDecimal::of($available)->multipliedBy(100)->dividedBy($total, 2, RoundingMode::Down),
        );
    }

    private function bar(CarbonImmutable $day, ?ComponentDaily $row): DayBar
    {
        if ($row === null || ($row->up_seconds + $row->degraded_seconds + $row->down_seconds + $row->maintenance_seconds) === 0) {
            return new DayBar($day, null, 0);
        }

        $status = match (true) {
            $row->down_seconds >= self::OUTAGE_DAY_SECONDS => PublicStatus::MajorOutage,
            $row->down_seconds > 0, $row->degraded_seconds > 0 => PublicStatus::Degraded,
            $row->up_seconds === 0 && $row->maintenance_seconds > 0 => PublicStatus::Maintenance,
            default => PublicStatus::Operational,
        };

        return new DayBar($day, $status, intdiv($row->down_seconds, 60));
    }

    /**
     * Çevrilebilir bir alanı okur: istenen dil, yoksa sitenin varsayılan dili, o da yoksa dolu ilk çeviri.
     * Yönetici içeriği tek dilde yazmış olsa bile ziyaretçi boş metin görmez.
     */
    private function text(Model $model, string $field, string $locale): string
    {
        /** @var array<string, string> $translations */
        $translations = method_exists($model, 'getTranslations') ? $model->getTranslations($field) : [];

        foreach ([$locale, (string) config('locales.default')] as $candidate) {
            if (filled($translations[$candidate] ?? null)) {
                return trim((string) $translations[$candidate]);
            }
        }

        return trim((string) (collect($translations)->first(fn ($value): bool => filled($value)) ?? ''));
    }

    private function groupName(string $key, string $locale): string
    {
        $path = 'monitoring_status.groups.'.$key;
        $name = __($path, [], $locale);

        return $name === $path ? Str::headline($key) : $name;
    }

    /**
     * Yayımlanmış olaylar: süren hepsi + son günlerde çözülenler.
     *
     * @return list<IncidentView>
     */
    private function incidents(string $locale, CarbonImmutable $now): array
    {
        return array_values(MonitoringIncident::query()
            ->where('is_public', true)
            ->where(fn ($query) => $query->whereNull('resolved_at')->orWhere('resolved_at', '>=', $now->subDays(self::RECENT_INCIDENT_DAYS)))
            ->with(['updates' => fn ($query) => $query->where('is_public', true)->orderByDesc('created_at')->orderByDesc('id')])
            ->orderByDesc('started_at')
            ->get()
            ->map(fn (MonitoringIncident $incident): IncidentView => $this->incidentView($incident, $locale))
            ->all());
    }

    private function incidentView(MonitoringIncident $incident, string $locale): IncidentView
    {
        $updates = array_values($incident->updates
            ->map(fn (IncidentUpdate $update): IncidentUpdateView => new IncidentUpdateView(
                kind: $update->kind->value,
                kindLabel: Lang::string('monitoring_status.incident.kinds.'.$update->kind->value, [], $locale),
                body: ($body = $this->text($update, 'body', $locale)) === '' ? null : $body,
                at: $update->created_at ?? $incident->started_at,
            ))
            // Metni olmayan, yalnızca bir "not" olan halkanın gösterilecek bir şeyi yoktur.
            ->filter(fn (IncidentUpdateView $view): bool => $view->body !== null || $view->kind !== IncidentUpdateKind::Note->value)
            ->all());

        $stage = $this->stage($incident, $updates);

        return new IncidentView(
            id: $incident->public_id,
            title: Lang::string('monitoring_status.incident.titles.'.$incident->peak_state->value, [], $locale),
            stage: $stage,
            stageLabel: Lang::string('monitoring_status.incident.stages.'.$stage, [], $locale),
            impact: PublicStatus::fromHealth($incident->peak_state),
            startedAt: $incident->started_at,
            resolvedAt: $incident->resolved_at,
            updates: $updates,
        );
    }

    /**
     * Olayın aşaması: çözülmüşse "çözüldü"; değilse en yeni aşama güncellemesi, yoksa "araştırılıyor".
     *
     * @param  list<IncidentUpdateView>  $updates  En yeniden eskiye
     */
    private function stage(MonitoringIncident $incident, array $updates): string
    {
        if ($incident->resolved_at !== null) {
            return IncidentUpdateKind::Resolved->value;
        }

        $stages = [IncidentUpdateKind::Investigating->value, IncidentUpdateKind::Identified->value, IncidentUpdateKind::Monitoring->value];

        foreach ($updates as $update) {
            if (in_array($update->kind, $stages, true)) {
                return $update->kind;
            }
        }

        return IncidentUpdateKind::Investigating->value;
    }

    /**
     * Yayımlanmış bakımlar: şu an süren ve yaklaşan gerçekleşmeler, başlangıca göre sıralı.
     *
     * @return list<MaintenanceView>
     */
    private function maintenance(string $locale, CarbonImmutable $now): array
    {
        $views = [];

        $windows = MaintenanceWindow::query()->where('is_public', true)->where('is_active', true)->whereNull('cancelled_at')->get();

        foreach ($windows as $window) {
            array_push($views, ...$this->occurrenceViews($window, $locale, $now, self::MAINTENANCE_HORIZON_DAYS));
        }

        usort($views, fn (MaintenanceView $a, MaintenanceView $b): int => $a->start <=> $b->start);

        return $views;
    }

    /**
     * Tek bir yayımlanmış bakım penceresinin sıradaki (süren ya da ilk yaklaşan) gerçekleşmesi: abone bildirimi için.
     * Tüm durum anlık görüntüsünü üretmez; ufuk, sayfadaki 14 günlük yaklaşan listeden uzundur ki uzak tarihli
     * bakım da duyurulabilsin. Pencere yayında değilse ya da gerçekleşmesi kalmadıysa null.
     */
    public function maintenanceNotice(string $publicId, string $locale, ?CarbonImmutable $now = null): ?MaintenanceView
    {
        $now ??= CarbonImmutable::now();

        $window = MaintenanceWindow::query()
            ->where('public_id', $publicId)->where('is_public', true)->where('is_active', true)->whereNull('cancelled_at')
            ->first();

        if ($window === null) {
            return null;
        }

        $views = $this->occurrenceViews($window, $locale, $now, self::NOTICE_HORIZON_DAYS);
        usort($views, fn (MaintenanceView $a, MaintenanceView $b): int => $a->start <=> $b->start);

        return $views[0] ?? null;
    }

    /** @return list<MaintenanceView> Pencerenin ufuk içindeki gerçekleşmeleri */
    private function occurrenceViews(MaintenanceWindow $window, string $locale, CarbonImmutable $now, int $horizonDays): array
    {
        $message = $this->text($window, 'public_message', $locale);
        $views = [];

        foreach ($this->calendar->occurrencesBetween($window, $now, $now->addDays($horizonDays)) as $occurrence) {
            $views[] = new MaintenanceView(
                id: $window->public_id,
                message: $message === '' ? __('monitoring_status.maintenance.generic', [], $locale) : $message,
                start: $occurrence->start,
                end: $occurrence->end,
                active: $occurrence->isActiveAt($now),
            );
        }

        return $views;
    }
}
