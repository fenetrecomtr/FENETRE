<?php

namespace App\Filament\Resources\Monitoring\Monitors\Pages;

use App\Enums\Monitoring\MonitorSource;
use App\Filament\Resources\Monitoring\Monitors\MonitorResource;
use App\Filament\Resources\Monitoring\Monitors\Schemas\MonitorForm;
use App\Models\Customer;
use App\Models\Installation;
use App\Models\Monitoring\InstallationMonitor;
use App\Services\Licensing\DomainName;
use App\Services\Monitoring\Engine\MonitorChecker;
use App\Services\Monitoring\Engine\MonitorProvisioner;
use Filament\Resources\Pages\CreateRecord;
use Filament\Resources\Pages\CreateRecord\Concerns\HasWizard;
use Filament\Schemas\Components\Wizard\Step;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Elle izleyici ekleme sihirbazı: müşteri/kurulum -> denetim -> gözden geçir. Kurulum yoksa burada oluşturulur;
 * izleyici otomatik (lisans) yolla aynı `MonitorProvisioner` üzerinden açılır, ardından yapılandırma yazılır.
 */
class CreateMonitor extends CreateRecord
{
    use HasWizard;

    protected static string $resource = MonitorResource::class;

    /** İzleyiciye yazılan yapılandırma alanları (sihirbazdaki kurulum alanları hariç). */
    private const CONFIGURATION_FIELDS = [
        'probe_enabled', 'probe_url', 'probe_method', 'expected_status', 'expected_keyword', 'probe_interval_seconds',
        'probe_timeout_seconds', 'degraded_latency_ms', 'stale_after_minutes', 'sla_target', 'notifications_enabled',
    ];

    /** @return array<int, Step> */
    protected function getSteps(): array
    {
        return [
            Step::make(__('monitoring_panel.steps.installation'))->schema(MonitorForm::installationFields())->columns(2),
            Step::make(__('monitoring_panel.steps.probe'))->schema([
                ...MonitorForm::probeFields(),
                ...MonitorForm::thresholdFields(),
                ...MonitorForm::notificationFields(),
            ])->columns(2),
            Step::make(__('monitoring_panel.steps.review'))->schema(MonitorForm::reviewFields())->columns(2),
        ];
    }

    /** @param  array<string, mixed>  $data */
    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data): InstallationMonitor {
            $installation = $this->resolveInstallation($data);
            $monitor = app(MonitorProvisioner::class)->ensureFor($installation, MonitorSource::Manual);

            $monitor->fill(Arr::only($data, self::CONFIGURATION_FIELDS))->save();

            return $monitor;
        });
    }

    /** Sihirbaz kaydedildiğinde "hemen denetle" seçiliyse ilk denetimi çalıştırır. */
    protected function afterCreate(): void
    {
        /** @var InstallationMonitor $monitor */
        $monitor = $this->getRecord();

        if (($this->data['check_after_create'] ?? false) && $monitor->probe_enabled) {
            app(MonitorChecker::class)->checkNow($monitor);
        }
    }

    /**
     * Seçilen mevcut kurulumu döndürür ya da müşteriye yeni kurulum açar.
     *
     * @param  array<string, mixed>  $data
     */
    private function resolveInstallation(array $data): Installation
    {
        if (($data['installation_mode'] ?? 'existing') === 'new') {
            // Yeni kurulum oluşturmak izleme iznini aşan bir işlemdir: kurulum ve müşteri izinleri ayrıca aranır.
            Gate::authorize('create', Installation::class);
            $customer = Customer::query()->findOrFail((int) $data['customer_id']);
            Gate::authorize('view', $customer);

            return $customer->installations()->create([
                'label' => $data['new_label'],
                'domain' => filled($data['new_domain'] ?? null) ? DomainName::normalize($data['new_domain']) : null,
            ]);
        }

        return Installation::query()
            ->where('customer_id', $data['customer_id'])
            ->findOrFail((int) $data['installation_id']);
    }
}
