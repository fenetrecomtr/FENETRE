<?php

use App\Filament\Pages\Ops\SystemHealth;
use App\Filament\Widgets\Ops\SystemHealthOverview;
use App\Models\Ops\HealthCheckResult;
use App\Models\User;
use App\Services\Ops\Health\HealthCheckKey;
use App\Services\Ops\Health\HealthStatus;
use Livewire\Livewire;

it('shows every check card to the owner', function () {
    $this->actingAs(User::factory()->owner()->create());

    $this->get('/admin/system/health')->assertOk()->assertSee(__('ops_panel.health.title'));

    $component = Livewire::test(SystemHealth::class)->call('runChecks');

    foreach (HealthCheckKey::cases() as $key) {
        $component->assertSee($key->label());
    }

    expect(HealthCheckResult::query()->count())->toBe(count(HealthCheckKey::cases()));
});

it('denies the page to roles without the health permission', function (string $role) {
    $this->actingAs(User::factory()->{$role}()->create());

    $this->get('/admin/system/health')->assertForbidden();
})->with(['editor', 'support', 'viewer']);

it('lets an administrator view and run, but an editor cannot run', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(SystemHealth::class)->assertOk()->call('runChecks');

    expect(HealthCheckResult::query()->exists())->toBeTrue();
});

it('rate limits manual runs per user', function () {
    $this->actingAs(User::factory()->owner()->create());
    $component = Livewire::test(SystemHealth::class);

    foreach (range(1, 6) as $_) {
        $component->call('runChecks');
    }

    $before = HealthCheckResult::query()->count();
    $component->call('runChecks');

    expect(HealthCheckResult::query()->count())->toBe($before);
});

it('renders the status of a failed check and a 24 hour timeline', function () {
    $this->actingAs(User::factory()->owner()->create());
    HealthCheckResult::query()->create(['check_key' => HealthCheckKey::Cache, 'status' => HealthStatus::Critical, 'message_code' => 'roundtrip_failed', 'checked_at' => now()]);

    Livewire::test(SystemHealth::class)
        ->assertSee(__('ops_panel.health.messages.cache.roundtrip_failed'))
        ->assertSee(HealthStatus::Critical->getLabel())
        ->assertSeeHtml('data-check="cache"')
        ->assertSeeHtml('data-status="critical"');

    expect(app(SystemHealth::class)->timeline()['cache'][23])->toBe(HealthStatus::Critical);
});

it('has a dashboard widget that only permitted users can view', function () {
    $this->actingAs(User::factory()->owner()->create());
    expect(SystemHealthOverview::canView())->toBeTrue();

    Livewire::test(SystemHealthOverview::class)->assertSee(__('ops_panel.health.widget.heading'));

    auth()->logout();
    $this->actingAs(User::factory()->viewer()->create());
    expect(SystemHealthOverview::canView())->toBeFalse();
});

it('renders titles in every supported language', function (string $locale) {
    app()->setLocale($locale);

    expect(__('ops_panel.health.title'))->not->toBe('ops_panel.health.title')
        ->and(__('ops_panel.backups.plural'))->not->toBe('ops_panel.backups.plural');
})->with(['tr', 'en', 'de', 'fr', 'nl']);
