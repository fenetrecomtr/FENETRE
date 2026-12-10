<?php

namespace App\Services\Monitoring\Status\Page;

use App\Services\Monitoring\Status\Data\ComponentView;
use App\Services\Monitoring\Status\Data\DayBar;
use App\Services\Monitoring\Status\Data\GroupView;
use App\Services\Monitoring\Status\Data\IncidentView;
use App\Services\Monitoring\Status\Data\MaintenanceView;
use App\Services\Monitoring\Status\Data\StatusSnapshot;
use App\Services\Monitoring\Status\PublicStatus;
use App\Services\Monitoring\Status\StatusSnapshotBuilder;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Lang;

/**
 * Durum anlık görüntüsünü şablonların kullanacağı sade dizilere çevirir. Metinler dil dosyalarından, durum adları, rozet
 * çeşidi ve ikon `PublicStatus`tan gelir; şablonlarda hesap ve eşik yoktur. Zamanlar herkese açık sayfada belirsizlik
 * olmasın diye UTC gösterilir (`<time datetime>` ayrıca saat dilimli ISO değeri taşır).
 */
final class StatusPagePresenter
{
    /** Özet şeridinde her zaman gösterilen durumlar (sıra: iyiden kötüye, ardından bakım). */
    private const STRIP_ORDER = [
        PublicStatus::Operational,
        PublicStatus::Degraded,
        PublicStatus::PartialOutage,
        PublicStatus::MajorOutage,
        PublicStatus::Maintenance,
    ];

    /**
     * Özet sayfasının tüm verisi.
     *
     * @return array<string, mixed>
     */
    public function summary(StatusSnapshot $snapshot): array
    {
        return [
            'overall' => $this->badge($snapshot->overall),
            'headline' => __('site_support_status.status.overall.'.$snapshot->overall->value),
            'updated' => $this->moment($snapshot->generatedAt),
            'strip' => $this->strip($snapshot),
            'groups' => array_map(fn (GroupView $group): array => $this->group($group), $snapshot->groups),
            'active' => array_map(fn (IncidentView $incident): array => $this->incident($incident), $snapshot->activeIncidents),
            'recent' => array_map(fn (IncidentView $incident): array => $this->incident($incident), $snapshot->recentIncidents),
            'maintenance' => array_map(fn (MaintenanceView $window): array => $this->maintenance($window), $snapshot->maintenance),
            'recentDays' => StatusSnapshotBuilder::RECENT_INCIDENT_DAYS,
            'historyDays' => StatusSnapshotBuilder::HISTORY_DAYS,
        ];
    }

    /**
     * Olay ayrıntı sayfasının verisi.
     *
     * @return array<string, mixed>
     */
    public function incidentDetail(IncidentView $incident): array
    {
        return ['incident' => $this->incident($incident, withUpdates: true)];
    }

    /**
     * Bir durumun rozet verisi: ad, çeşit ve ikon.
     *
     * @return array{value: string, label: string, variant: string, icon: string}
     */
    public function badge(PublicStatus $status): array
    {
        return ['value' => $status->value, 'label' => $status->label(), 'variant' => $status->variant(), 'icon' => $status->icon()];
    }

    /**
     * Durum başına bileşen sayısı. Sıfır olanlar da gösterilir: şeridin yapısı sabit kalır, "hiç yok" bilgisi de bilgidir.
     *
     * @return list<array{value: string, label: string, variant: string, icon: string, count: int}>
     */
    private function strip(StatusSnapshot $snapshot): array
    {
        $counts = array_fill_keys(array_map(fn (PublicStatus $status): string => $status->value, self::STRIP_ORDER), 0);

        foreach ($snapshot->groups as $group) {
            foreach ($group->components as $component) {
                $counts[$component->status->value]++;
            }
        }

        return array_map(fn (PublicStatus $status): array => [...$this->badge($status), 'count' => $counts[$status->value]], self::STRIP_ORDER);
    }

    /** @return array<string, mixed> */
    private function group(GroupView $group): array
    {
        return [
            'key' => $group->key,
            'name' => $group->name,
            'status' => $this->badge($group->status),
            'components' => array_map(fn (ComponentView $component): array => $this->component($component), $group->components),
        ];
    }

    /** @return array<string, mixed> */
    private function component(ComponentView $component): array
    {
        $bars = array_map(fn (DayBar $bar): array => $this->bar($bar), $component->bars);

        return [
            'id' => $component->id,
            'name' => $component->name,
            'description' => $component->description,
            'status' => $this->badge($component->status),
            'uptime' => $component->uptime === null ? null : __('site_support_status.status.components.uptime', ['percent' => PercentLabel::format($component->uptime, app()->getLocale())]),
            'bars' => $bars,
            // Erişilebilir tablo yalnız sorunlu günleri listeler; hiç yoksa tek bir "kesinti yok" cümlesi gösterilir.
            'issues' => array_values(array_filter($bars, fn (array $bar): bool => $bar['issue'])),
        ];
    }

    /**
     * 90 günlük çubuğun bir günü.
     *
     * @return array{iso: string, day: string, shortDay: string, state: string, label: string, minutes: string|null, issue: bool, status: string}
     */
    private function bar(DayBar $bar): array
    {
        $date = $this->localized($bar->day);
        $day = $date->isoFormat('LL');
        $label = $bar->status === null ? Lang::string('site_support_status.status.bars.no_data') : $bar->status->label();

        return [
            'iso' => $bar->day->toDateString(),
            'day' => $day,
            // Dar tablo sütununda tek satırda kalan kısa biçim.
            'shortDay' => $date->isoFormat('ll'),
            'state' => $bar->status?->barState() ?? 'no-data',
            'label' => $day.': '.$label,
            'minutes' => $bar->downMinutes > 0 ? Lang::string('site_support_status.status.bars.minutes', ['count' => $bar->downMinutes]) : null,
            'issue' => $bar->status !== null && $bar->status !== PublicStatus::Operational,
            'status' => $label,
        ];
    }

    /** @return array<string, mixed> */
    private function incident(IncidentView $incident, bool $withUpdates = false): array
    {
        return [
            'id' => $incident->id,
            'title' => $incident->title,
            'stage' => $incident->stageLabel,
            'resolved' => $incident->resolvedAt !== null,
            'impact' => $this->badge($incident->impact),
            'started' => $this->moment($incident->startedAt),
            'ended' => $incident->resolvedAt === null ? null : $this->moment($incident->resolvedAt),
            'url' => route('status.incident', ['incident' => $incident->id, 'lang' => app()->getLocale()]),
            'latest' => $incident->updates === [] ? null : $incident->updates[0]->body,
            'updates' => $withUpdates ? array_map(fn ($update): array => [
                'kind' => $update->kindLabel,
                'body' => $update->body,
                'at' => $this->moment($update->at),
            ], $incident->updates) : [],
        ];
    }

    /** @return array<string, mixed> */
    private function maintenance(MaintenanceView $window): array
    {
        return [
            'id' => $window->id,
            'message' => $window->message,
            'active' => $window->active,
            'start' => $this->moment($window->start),
            'end' => $this->moment($window->end),
        ];
    }

    /**
     * Bir zaman noktası: okunur metin (UTC) ve `<time datetime>` değeri.
     *
     * @return array{label: string, iso: string}
     */
    private function moment(CarbonImmutable $at): array
    {
        $utc = $this->localized($at->utc());

        return ['label' => $utc->isoFormat('LLL').' UTC', 'iso' => $utc->toIso8601String()];
    }

    /** Zamanı uygulama diliyle biçimlenecek hale getirir (`locale()` bağımsız çağrıldığında yalnız tanımlayıcıyı döndürür). */
    private function localized(CarbonImmutable $at): CarbonImmutable
    {
        $localized = $at->locale(app()->getLocale());

        return $localized instanceof CarbonImmutable ? $localized : $at;
    }
}
