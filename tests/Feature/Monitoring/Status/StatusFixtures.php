<?php

namespace Tests\Feature\Monitoring\Status;

use App\Enums\Monitoring\HealthState;
use App\Enums\Monitoring\IncidentUpdateKind;
use App\Models\Monitoring\Component;
use App\Models\Monitoring\IncidentUpdate;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\MaintenanceWindow;
use App\Models\Monitoring\MonitoringIncident;
use App\Settings\MonitoringSettings;

/** Durum sayfası testlerinin ortak yardımcıları. */
final class StatusFixtures
{
    /** Halka açık sayfayı ayarlardan açar ya da kapatır. */
    public static function enable(bool $enabled = true): void
    {
        $settings = app(MonitoringSettings::class);
        $settings->public_status_enabled = $enabled;
        $settings->save();
    }

    /** @param  array<string, mixed>  $attributes */
    public static function component(string $key, HealthState $state = HealthState::Up, array $attributes = []): Component
    {
        $component = new Component(['key' => $key, 'group_key' => 'platform', 'sort' => 1, 'is_public' => true, ...$attributes]);
        $component->setTranslation('name', 'tr', 'Ad '.$key)->setTranslation('name', 'en', 'Name '.$key)->setTranslation('description', 'en', 'Description '.$key);
        $component->forceFill(['state' => $state]);
        $component->save();

        return $component;
    }

    /** Müşteri kurulumuna bağlı, yayımlanmış bir olay ve halka açık bir güncelleme. */
    public static function publicIncident(InstallationMonitor $monitor, ?string $body = 'We are looking into it.', string $locale = 'en'): MonitoringIncident
    {
        $incident = MonitoringIncident::factory()->create(['monitor_id' => $monitor->id, 'is_public' => true]);

        if ($body !== null) {
            $update = new IncidentUpdate(['incident_id' => $incident->id, 'kind' => IncidentUpdateKind::Investigating, 'is_public' => true, 'created_at' => now()]);
            $update->setTranslation('body', $locale, $body);
            $update->save();
        }

        return $incident;
    }

    public static function publicMaintenance(string $message = 'Database upgrade.', bool $active = false): MaintenanceWindow
    {
        $window = MaintenanceWindow::factory()->create([
            'title' => 'Internal title for ACME Corp',
            'is_public' => true,
            'applies_to_all' => true,
            'starts_at' => $active ? now()->subMinutes(10) : now()->addDays(2),
            'duration_minutes' => 60,
        ]);
        $window->setTranslation('public_message', 'en', $message)->save();

        return $window;
    }
}
