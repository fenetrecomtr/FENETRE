<?php

use App\Enums\Monitoring\HealthState;
use App\Enums\Monitoring\MonitorSource;
use App\Events\Monitoring\InstallationSeen;
use App\Events\Monitoring\Live\MonitoringLiveEvent;
use App\Filament\Resources\Monitoring\Monitors\Pages\CreateMonitor;
use App\Filament\Widgets\Monitoring\MonitoringStatusStrip;
use App\Livewire\Monitoring\LiveBoard;
use App\Models\Customer;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\User;
use App\Services\Monitoring\Engine\HealthEvaluator;
use App\Services\Monitoring\Engine\StaleDetector;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Tests\Feature\Monitoring\Engine\EngineFixtures;
use Tests\TestCase;

/*
| Kabul: izleme (fenetrecomtr.md §3.8, §1.2 "kurulum izleme"). Beş durum, manuel + otomatik ekleme,
| anlık akış, bayat ve dalgalı tespiti.
*/

uses(TestCase::class, RefreshDatabase::class);

require_once __DIR__.'/../Feature/Monitoring/Engine/EngineFixtures.php';

afterEach(fn () => Date::setTestNow());

it('[M1] shows the summary strip with all, up, degraded, down, stale and flapping counters', function () {
    InstallationMonitor::factory()->up()->count(2)->create();
    InstallationMonitor::factory()->degraded()->create();
    InstallationMonitor::factory()->down()->create();
    InstallationMonitor::factory()->stale()->create();
    InstallationMonitor::factory()->flapping()->create();

    $this->actingAs(User::factory()->owner()->create());

    $strip = Livewire::test(MonitoringStatusStrip::class);

    foreach (['all', 'up', 'degraded', 'down', 'stale', 'flapping'] as $key) {
        $strip->assertSeeHtml('data-status="'.$key.'"');
    }

    // Sayaç değerleri kurulan izleyicilerle eşleşir.
    expect(collect($strip->instance()->cells())->pluck('count', 'key')->all())
        ->toBe(['all' => 6, 'up' => 2, 'degraded' => 1, 'down' => 1, 'stale' => 1, 'flapping' => 1]);

    // Beş durumun her biri ayrı etiket, simge ve renge sahiptir; renk tek ipucu değildir.
    $states = collect([HealthState::Up, HealthState::Degraded, HealthState::Down, HealthState::Stale, HealthState::Flapping]);
    expect($states->map->getLabel()->unique())->toHaveCount(5)
        ->and($states->map(fn (HealthState $state) => $state->getIcon()->name)->unique())->toHaveCount(5)
        ->and($states->every(fn (HealthState $state) => $state->countsInStrip()))->toBeTrue();
});

it('[M2] adds installations manually and automatically', function () {
    $this->actingAs(User::factory()->owner()->create());
    $customer = Customer::create(['type' => 'organization', 'name' => 'Manual Org', 'locale' => 'en']);

    // Manuel ekleme: panel formu yeni kurulum ve izleyici açar.
    Livewire::test(CreateMonitor::class)
        ->fillForm([
            'customer_id' => $customer->id,
            'installation_mode' => 'new',
            'new_label' => 'Manual Install',
            'new_domain' => 'manual.example.com',
            'probe_enabled' => true,
            'expected_status' => '200',
            'probe_interval_seconds' => 120,
            'check_after_create' => false,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $manual = InstallationMonitor::query()->whereHas('installation', fn ($query) => $query->where('label', 'Manual Install'))->sole();
    expect($manual->source)->toBe(MonitorSource::Manual);

    // Otomatik ekleme: lisans etkinleştirme/kontrol sinyali kurulumu izleyiciye bağlar.
    $auto = EngineFixtures::monitor();
    $installation = $auto->installation;
    $auto->forceDelete();

    InstallationSeen::dispatch($installation, 'check', '1.0.0', 'ok', CarbonImmutable::now());

    $created = InstallationMonitor::query()->where('installation_id', $installation->id)->sole();
    expect($created->source)->toBe(MonitorSource::License)->and($created->reported_version)->toBe('1.0.0');
});

it('[M3] streams live data: a state change is broadcast and the live board renders it', function () {
    Date::setTestNow(CarbonImmutable::parse('2026-12-03 12:00:00', 'UTC'));
    Event::fake([MonitoringLiveEvent::class]);

    $monitor = EngineFixtures::monitor();
    app(HealthEvaluator::class)->onProbe($monitor, EngineFixtures::ok());

    Event::assertDispatched(MonitoringLiveEvent::class, fn (MonitoringLiveEvent $event): bool => $event->kind === 'monitor.state' && $event->to === HealthState::Up->value);

    $this->actingAs(User::factory()->owner()->create());
    Livewire::test(LiveBoard::class)->assertSeeHtml('data-live-count="up"');
});

it('[M4] marks silent installations stale and unstable ones flapping, like professional uptime products', function () {
    $clock = CarbonImmutable::parse('2026-12-03 12:00:00', 'UTC');
    Date::setTestNow($clock);

    // Bayat: yalnız sinyal bekleyen (pasif) izleyici 36 saat sessiz kalırsa bayatlar.
    $passive = InstallationMonitor::factory()->passiveOnly()->up()->create(['last_signal_at' => $clock, 'last_passive_at' => $clock]);
    Date::setTestNow($clock->addHours(40));
    app(StaleDetector::class)->sweep();

    expect($passive->fresh()->state)->toBe(HealthState::Stale);

    // Dalgalı: art arda iniş çıkış, her geçişi ayrı alarm yapmadan "flapping" olur.
    Date::setTestNow($clock);
    $monitor = EngineFixtures::monitor();
    $evaluator = app(HealthEvaluator::class);
    $time = $clock;

    foreach (['ok', 'ok', 'fail', 'ok', 'fail', 'ok', 'fail', 'ok', 'fail', 'ok', 'fail', 'ok', 'fail', 'ok'] as $step) {
        Date::setTestNow($time);
        $evaluator->onProbe($monitor->fresh(), $step === 'ok' ? EngineFixtures::ok($time) : EngineFixtures::fail($time));
        $time = $time->addMinute();
    }

    expect($monitor->fresh()->state)->toBe(HealthState::Flapping)->and($monitor->fresh()->is_flapping)->toBeTrue();
});
