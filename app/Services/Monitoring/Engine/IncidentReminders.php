<?php

namespace App\Services\Monitoring\Engine;

use App\Enums\Monitoring\HealthState;
use App\Enums\Monitoring\IncidentStatus;
use App\Models\Monitoring\MonitoringIncident;
use App\Settings\MonitoringSettings;
use Carbon\CarbonImmutable;

/**
 * Kapalı veya bayat olay açıkken, kabul edilmediği sürece `reminder_minutes` aralığıyla yinelenen hatırlatma.
 * Olay kabul edilince (ya da düzelince) hatırlatma durur.
 */
class IncidentReminders
{
    public function __construct(
        private readonly MonitoringSettings $settings,
        private readonly MonitoringNotifier $notifier,
    ) {}

    /** @return int Gönderilen hatırlatma sayısı */
    public function sweep(?CarbonImmutable $now = null): int
    {
        $now ??= CarbonImmutable::now();
        $threshold = $now->subMinutes($this->settings->reminder_minutes);
        $incidents = MonitoringIncident::query()
            ->where('status', IncidentStatus::Open)
            ->whereHas('monitor', fn ($query) => $query->whereIn('state', [HealthState::Down->value, HealthState::Stale->value]))
            ->get();

        return $this->notifier->remindMany(
            $incidents,
            $now,
            fn (MonitoringIncident $incident): bool => ($incident->last_notified_at ?? $incident->started_at)->lessThanOrEqualTo($threshold),
        );
    }
}
