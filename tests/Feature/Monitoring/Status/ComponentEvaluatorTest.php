<?php

use App\Enums\Licensing\SigningKeyStatus;
use App\Enums\Monitoring\HealthState;
use App\Events\Monitoring\Live\MonitoringLiveEvent;
use App\Models\LicenseSigningKey;
use App\Models\Monitoring\Component;
use App\Services\Monitoring\Status\Checks\ComponentCheck;
use App\Services\Monitoring\Status\Checks\ComponentCheckRegistry;
use App\Services\Monitoring\Status\Checks\LicenseApiCheck;
use App\Services\Monitoring\Status\Checks\SupportCheck;
use App\Services\Monitoring\Status\Checks\WebsiteCheck;
use App\Services\Monitoring\Status\ComponentEvaluator;
use App\Services\Monitoring\Status\DefaultComponents;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Event;
use Tests\Feature\Monitoring\Status\StatusFixtures;

require_once __DIR__.'/StatusFixtures.php';

/** Verilen sonucu dönen sahte iç denetim sınıfını kayıt defterine bağlar. */
function fakeCheck(HealthState $result): string
{
    $class = LicenseApiCheck::class;
    app()->bind($class, fn (): ComponentCheck => new class($result) implements ComponentCheck
    {
        public function __construct(private readonly HealthState $result) {}

        public function evaluate(): HealthState
        {
            return $this->result;
        }
    });

    return $class;
}

beforeEach(function (): void {
    $this->t0 = CarbonImmutable::parse('2026-12-03 12:00:00', 'UTC');
});

it('adds the elapsed time to the counter of the state that was in effect', function (): void {
    $component = StatusFixtures::component('license_api', HealthState::Up, ['check_class' => fakeCheck(HealthState::Up)]);
    $evaluator = app(ComponentEvaluator::class);

    $evaluator->evaluate($component, $this->t0);
    $evaluator->evaluate($component->fresh(), $this->t0->addMinute());

    $row = $component->daily()->sole();

    expect($row->up_seconds)->toBe(60)->and($row->down_seconds)->toBe(0);
});

it('counts the interval against the previous state and then switches', function (): void {
    $component = StatusFixtures::component('license_api', HealthState::Up, ['check_class' => fakeCheck(HealthState::Down)]);
    $evaluator = app(ComponentEvaluator::class);

    $evaluator->evaluate($component, $this->t0);
    expect($component->fresh()->state)->toBe(HealthState::Down);

    $evaluator->evaluate($component->fresh(), $this->t0->addMinute());
    $evaluator->evaluate($component->fresh(), $this->t0->addMinutes(2));

    $row = $component->daily()->sole();
    expect($row->down_seconds)->toBe(120)->and($row->up_seconds)->toBe(0);
});

it('does not count a long gap between checks as measured time', function (): void {
    $component = StatusFixtures::component('license_api', HealthState::Up, ['check_class' => fakeCheck(HealthState::Up)]);
    $evaluator = app(ComponentEvaluator::class);

    $evaluator->evaluate($component, $this->t0);
    $evaluator->evaluate($component->fresh(), $this->t0->addHours(3));

    expect($component->daily()->sole()->up_seconds)->toBe(180);
});

it('attributes maintenance time to the manual override', function (): void {
    $component = StatusFixtures::component('license_api', HealthState::Up, ['check_class' => fakeCheck(HealthState::Up), 'status_override' => HealthState::Maintenance]);
    $evaluator = app(ComponentEvaluator::class);

    $evaluator->evaluate($component, $this->t0);
    $evaluator->evaluate($component->fresh(), $this->t0->addMinute());

    $row = $component->daily()->sole();
    expect($row->maintenance_seconds)->toBe(60)->and($row->up_seconds)->toBe(0);
});

it('broadcasts a component event only when the visible state changes', function (): void {
    Event::fake([MonitoringLiveEvent::class]);

    $component = StatusFixtures::component('license_api', HealthState::Up, ['check_class' => fakeCheck(HealthState::Down)]);
    $evaluator = app(ComponentEvaluator::class);

    expect($evaluator->evaluate($component, $this->t0))->toBeTrue()
        ->and($evaluator->evaluate($component->fresh(), $this->t0->addMinute()))->toBeFalse();

    Event::assertDispatchedTimes(MonitoringLiveEvent::class, 1);
    Event::assertDispatched(MonitoringLiveEvent::class, fn (MonitoringLiveEvent $e): bool => $e->kind === 'component.state' && $e->from === 'up' && $e->to === 'down');
});

it('keeps the state of a component without an internal check', function (): void {
    $component = StatusFixtures::component('manual_one', HealthState::Degraded);

    app(ComponentEvaluator::class)->evaluate($component, $this->t0);

    expect($component->fresh()->state)->toBe(HealthState::Degraded);
});

it('treats a crashing check as down instead of failing the whole run', function (): void {
    app()->bind(LicenseApiCheck::class, fn (): ComponentCheck => new class implements ComponentCheck
    {
        public function evaluate(): HealthState
        {
            throw new RuntimeException('boom');
        }
    });
    $component = StatusFixtures::component('license_api', HealthState::Up, ['check_class' => LicenseApiCheck::class]);

    app(ComponentEvaluator::class)->evaluate($component, $this->t0);

    expect($component->fresh()->state)->toBe(HealthState::Down);
});

it('only resolves checks from the whitelist', function (): void {
    $registry = app(ComponentCheckRegistry::class);

    expect($registry->resolve('Illuminate\\Support\\Str'))->toBeNull()
        ->and($registry->resolve(null))->toBeNull()
        ->and($registry->resolve(WebsiteCheck::class))->toBeInstanceOf(WebsiteCheck::class)
        ->and(array_keys($registry->options()))->toHaveCount(4);
});

it('reports the license API down without an active signing key and up with one', function (): void {
    expect(app(LicenseApiCheck::class)->evaluate())->toBe(HealthState::Down);

    LicenseSigningKey::factory()->create(['status' => SigningKeyStatus::Active]);

    expect(app(LicenseApiCheck::class)->evaluate())->toBe(HealthState::Up);
});

it('reports the website up on a healthy database and cache', function (): void {
    expect(app(WebsiteCheck::class)->evaluate())->toBe(HealthState::Up);
});

it('degrades support while the mail driver does not deliver', function (): void {
    config(['mail.default' => 'log']);
    expect(app(SupportCheck::class)->evaluate())->toBe(HealthState::Degraded);

    config(['mail.default' => 'smtp']);
    expect(app(SupportCheck::class)->evaluate())->toBe(HealthState::Up);
});

it('seeds the four default components once, in every language, and never overwrites admin changes', function (): void {
    $defaults = app(DefaultComponents::class);

    expect($defaults->ensure())->toBe(4);

    $license = Component::query()->where('key', 'license_api')->sole();
    expect($license->getTranslation('name', 'de'))->toBe('Lizenz-API')
        ->and($license->getTranslation('name', 'tr'))->toBe('Lisans API')
        ->and(array_keys($license->getTranslations('name')))->toEqualCanonicalizing(array_keys(config('locales.supported')));

    $license->setTranslation('name', 'en', 'Renamed')->save();
    expect($defaults->ensure())->toBe(0)
        ->and($license->fresh()->getTranslation('name', 'en'))->toBe('Renamed');
});

it('refreshes through the console command and prunes old counters once a day', function (): void {
    $component = StatusFixtures::component('manual_one');
    $component->daily()->create(['day' => now()->subDays(900)->toDateString(), 'up_seconds' => 10]);
    $component->daily()->create(['day' => now()->subDays(2)->toDateString(), 'up_seconds' => 10]);

    $this->artisan('monitoring:status-refresh')->assertSuccessful();

    expect($component->daily()->count())->toBe(1);

    // Aynı gün ikinci çalıştırma temizliği tekrarlamaz: eski sayaç yeniden eklenir ve silinmez.
    $expired = fn (): int => $component->daily()->where('day', '<', now()->subDays(800)->toDateString())->count();
    $component->daily()->create(['day' => now()->subDays(901)->toDateString(), 'up_seconds' => 10]);
    $this->artisan('monitoring:status-refresh')->assertSuccessful();
    expect($expired())->toBe(1);

    // Ertesi gün kilit değişir ve temizlik yeniden çalışır.
    $this->travel(1)->days();
    $this->artisan('monitoring:status-refresh')->assertSuccessful();
    expect($expired())->toBe(0);
});
