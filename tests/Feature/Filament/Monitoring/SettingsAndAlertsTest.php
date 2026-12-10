<?php

use App\Enums\Monitoring\AlertChannel;
use App\Enums\Monitoring\HealthState;
use App\Filament\Pages\Monitoring\ManageAlertSubscriptions;
use App\Filament\Pages\Monitoring\ManageMonitoringSettings;
use App\Filament\Resources\Monitoring\Support\MonitoringSettingsDefaults;
use App\Models\Monitoring\AlertSubscription;
use App\Models\User;
use App\Settings\MonitoringSettings;
use Livewire\Livewire;

describe('settings', function () {
    it('opens for owner and admin and is hidden from the other roles', function (string $role, int $status) {
        $this->actingAs(User::factory()->{$role}()->create());

        $this->get('/admin/monitoring-settings')->assertStatus($status);
    })->with([['owner', 200], ['admin', 200], ['support', 403], ['viewer', 403], ['editor', 403]]);

    it('keeps the form defaults identical to the migration', function () {
        $stored = collect(MonitoringSettingsDefaults::all())->mapWithKeys(fn ($value, string $key): array => [$key => app(MonitoringSettings::class)->{$key}]);

        expect($stored->all())->toEqual(MonitoringSettingsDefaults::all());
    });

    it('rejects values that contradict each other', function (array $state, string $errorField) {
        $this->actingAs(User::factory()->owner()->create());
        withSudo();

        Livewire::test(ManageMonitoringSettings::class)
            ->fillForm($state)
            ->call('save')
            ->assertHasFormErrors([$errorField]);
    })->with([
        'retry not below interval' => [['probe_interval_seconds' => 60, 'retry_interval_seconds' => 90], 'retry_interval_seconds'],
        'flapping stop not below start' => [['flap_start_percent' => 40, 'flap_stop_percent' => 60], 'flap_stop_percent'],
        'interval out of range' => [['probe_interval_seconds' => 5], 'probe_interval_seconds'],
    ]);

    it('saves valid changes only after the password check', function () {
        $this->actingAs(User::factory()->owner()->create());

        Livewire::test(ManageMonitoringSettings::class)
            ->fillForm(['probe_interval_seconds' => 120, 'sudo_password' => 'yanlis'])
            ->call('save');

        expect(app(MonitoringSettings::class)->probe_interval_seconds)->not->toBe(120);

        withSudo();

        Livewire::test(ManageMonitoringSettings::class)
            ->fillForm(['probe_interval_seconds' => 120])
            ->call('save')
            ->assertHasNoFormErrors();

        expect(app(MonitoringSettings::class)->probe_interval_seconds)->toBe(120);
    });
});

describe('alert subscriptions', function () {
    it('lets any viewer manage their own subscription', function () {
        $user = User::factory()->viewer()->create();
        $this->actingAs($user);

        $this->get('/admin/monitoring-alerts')->assertOk();

        Livewire::test(ManageAlertSubscriptions::class)
            ->fillForm(['database' => ['enabled' => true, 'min_state' => HealthState::Down->value], 'mail' => ['enabled' => false]])
            ->call('save')
            ->assertHasNoFormErrors();

        expect(AlertSubscription::query()->where('user_id', $user->id)->pluck('channel')->all())->toEqual([AlertChannel::Database]);
    });

    it('requires at least one channel', function () {
        $user = User::factory()->admin()->create();
        $this->actingAs($user);
        AlertSubscription::query()->create(['user_id' => $user->id, 'channel' => AlertChannel::Database, 'min_state' => HealthState::Down->value]);

        Livewire::test(ManageAlertSubscriptions::class)
            ->fillForm(['database' => ['enabled' => false], 'mail' => ['enabled' => false]])
            ->call('save')
            ->assertNotified(__('monitoring_panel.alerts.need_one_channel'));

        // Koruma: tüm kanallar kapalıyken mevcut abonelik silinmez.
        expect(AlertSubscription::query()->where('user_id', $user->id)->count())->toBe(1);
    });
});
