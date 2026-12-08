<?php

namespace Database\Factories\Monitoring;

use App\Enums\CustomerType;
use App\Enums\Monitoring\HealthState;
use App\Enums\Monitoring\MonitorSource;
use App\Enums\Monitoring\ProbeFailure;
use App\Enums\Monitoring\StateReason;
use App\Models\Customer;
use App\Models\Installation;
use App\Models\Monitoring\InstallationMonitor;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends Factory<InstallationMonitor>
 */
class InstallationMonitorFactory extends Factory
{
    protected $model = InstallationMonitor::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'installation_id' => fn (): int => $this->newInstallation()->id,
            'source' => MonitorSource::Manual,
            'is_enabled' => true,
            'probe_enabled' => true,
            'probe_method' => 'GET',
            'expected_status' => '200-299',
            'notifications_enabled' => true,
        ];
    }

    /** Sağlıklı: son denetim başarılı. */
    /**
     * Kurulum gözlemcisi her kurulum için izleyiciyi hemen açar; açık verilen kuruluma fabrika izleyicisi
     * yazılırken önceden açılmış otomatik kayıt kaldırılır (kurulum başına tek satır kuralı).
     *
     * @param  array<string, mixed>  $attributes
     */
    public function newModel(array $attributes = []): Model
    {
        if (isset($attributes['installation_id'])) {
            InstallationMonitor::withTrashed()->where('installation_id', $attributes['installation_id'])->forceDelete();
        }

        return parent::newModel($attributes);
    }

    public function up(): static
    {
        return $this->withState(HealthState::Up, StateReason::Healthy, HealthState::Up);
    }

    /** Yavaşlayan. */
    public function degraded(): static
    {
        return $this->withState(HealthState::Degraded, StateReason::SlowResponse, HealthState::Degraded);
    }

    /** Kapalı: ardışık başarısızlıklar eşiği aşmış. */
    public function down(): static
    {
        return $this->withState(HealthState::Down, StateReason::ConnectionFailed, HealthState::Down)->state([
            'consecutive_failures' => 3,
            'last_failure_code' => ProbeFailure::Connect,
        ]);
    }

    /** Bayat: sinyal eskimiş. */
    public function stale(): static
    {
        return $this->withState(HealthState::Stale, StateReason::NoSignal, HealthState::Up)->state([
            'last_signal_at' => now()->subDay(),
            'last_probe_at' => now()->subDay(),
        ]);
    }

    /** Dalgalı. */
    public function flapping(): static
    {
        return $this->withState(HealthState::Flapping, StateReason::Flapping, HealthState::Up)->state([
            'is_flapping' => true,
            'flapping_since' => now(),
            'flap_score' => 60,
        ]);
    }

    /** Yalnız pasif sinyal bekleyen (alan adı olmayan) izleyici. */
    public function passiveOnly(): static
    {
        return $this->state(['probe_enabled' => false]);
    }

    /** Duraklatılmış izleyici. */
    public function paused(): static
    {
        return $this->state([
            'is_enabled' => false,
            'state' => HealthState::Paused,
            'state_reason' => StateReason::Paused,
        ]);
    }

    private function withState(HealthState $state, StateReason $reason, HealthState $health): static
    {
        return $this->state([
            'state' => $state,
            'health' => $health,
            'state_reason' => $reason,
            'state_since' => now(),
            'last_probe_at' => now(),
            'last_signal_at' => now(),
        ]);
    }

    private function newInstallation(): Installation
    {
        $customer = Customer::query()->create([
            'type' => CustomerType::Organization,
            'name' => fake()->company(),
            'locale' => config('locales.default'),
        ]);

        // Kurulum gözlemcisi izleyiciyi kendisi açardı; fabrika kendi izleyicisini yazdığından açma geçici kapatılır.
        $previous = config('monitoring.provision_on_create');
        config(['monitoring.provision_on_create' => false]);

        try {
            return $customer->installations()->create([
                'label' => fake()->words(2, true),
                'domain' => fake()->unique()->domainName(),
            ]);
        } finally {
            config(['monitoring.provision_on_create' => $previous]);
        }
    }
}
