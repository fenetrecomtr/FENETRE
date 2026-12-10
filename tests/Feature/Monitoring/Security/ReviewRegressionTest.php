<?php

use App\Models\Monitoring\ComponentSubscriber;
use App\Models\Monitoring\InstallationMonitor;
use App\Services\Monitoring\Passive\PassiveSignalRecorder;
use App\Services\Monitoring\Probe\IpRanges;
use App\Services\Monitoring\Status\Subscriptions\SubscriberStatus;
use App\Services\Monitoring\Status\Subscriptions\SubscriptionService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Monitoring\Status\StatusFixtures;

require_once __DIR__.'/../Status/StatusFixtures.php';

/*
| W6 bağımsız inceleme bulgularının regresyon testleri (SSRF, halka açık yüzey, abonelik, heartbeat kısıtlaması).
*/

it('blocks deprecated ipv4-compatible ipv6 forms and documentation space', function (string $ip): void {
    expect(IpRanges::isPublic($ip))->toBeFalse();
})->with(['::', '::1', '::7f00:1', '::a00:1', '3fff::1', '::ffff:10.0.0.1', '64:ff9b::a9fe:a9fe']);

it('still treats ordinary public addresses as public', function (string $ip): void {
    expect(IpRanges::isPublic($ip))->toBeTrue();
})->with(['93.184.216.34', '2606:2800:220:1::1']);

it('rejects malformed incident identifiers at the routing layer, before any controller or cache work', function (): void {
    StatusFixtures::enable();
    Cache::flush();

    // Rota kısıtı ULID dışı değerleri denetleyiciye (ve önbelleğe) ulaşmadan eler.
    foreach (['not-a-ulid', str_repeat('a', 500)] as $identifier) {
        $route = rescue(fn () => app('router')->getRoutes()->match(Request::create('/status/incidents/'.$identifier)), null, false);

        expect($route?->getName())->not->toBe('status.incident');
    }

    $this->get('/status/incidents/'.str_repeat('a', 500))->assertNotFound();
    $this->get('/status/incidents/not-a-ulid')->assertNotFound();
    $this->get('/status/incidents/..%2F..%2Fetc')->assertNotFound();
});

it('does not let an old confirm link resubscribe an address that unsubscribed', function (): void {
    StatusFixtures::enable();
    Mail::fake();
    $service = app(SubscriptionService::class);

    $service->request('reader@example.com', 'en');
    $subscriber = ComponentSubscriber::query()->firstOrFail();
    $service->confirm($subscriber);
    $service->unsubscribe($subscriber->fresh());

    $link = $service->confirmUrl($subscriber->fresh());
    $this->post($link)->assertOk()->assertDontSee('Subscription Confirmed');

    expect($subscriber->fresh()->status)->toBe(SubscriberStatus::Unsubscribed);
});

it('counts an over-long reported version against the throttle like any other repeat', function (): void {
    $monitor = InstallationMonitor::factory()->create();
    $recorder = app(PassiveSignalRecorder::class);
    $version = str_repeat('9', 80);
    $at = CarbonImmutable::parse('2026-12-03 12:00:00');

    expect($recorder->record($monitor->installation, 'heartbeat', $version, $at))->toBeTrue()
        ->and($recorder->record($monitor->installation, 'heartbeat', $version, $at->addSeconds(5)))->toBeFalse();
});
