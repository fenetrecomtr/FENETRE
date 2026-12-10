<?php

use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\MaintenanceWindow;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Feature\Monitoring\Status\StatusFixtures;

require_once __DIR__.'/StatusFixtures.php';

beforeEach(function (): void {
    StatusFixtures::enable();
    Cache::flush();
    RateLimiter::clear('status-page');
});

it('answers 404 on every public endpoint while the page is disabled', function (string $path): void {
    StatusFixtures::enable(false);

    $this->get($path)->assertNotFound();
})->with(['/status', '/status/summary.json', '/status/feed.atom', '/status/feed.rss', '/status/incidents/01JABCDEFGHJKMNPQRSTVWXYZ0']);

it('keeps unpublished maintenance windows off the page', function (): void {
    MaintenanceWindow::factory()->create(['is_public' => false, 'title' => 'Secret window', 'public_message' => 'Hidden notice', 'starts_at' => now()->addDay()]);

    $this->get('/status?lang=en')->assertDontSee('Secret window')->assertDontSee('Hidden notice');
    expect($this->get('/status/summary.json?lang=en')->json('scheduled_maintenances'))->toBe([]);

    // Karşı deneme: aynı pencere yayımlanınca besleme ve sayfada görünür.
    MaintenanceWindow::factory()->create(['is_public' => true, 'public_message' => 'Visible notice', 'starts_at' => now()->addDay()]);
    Cache::flush();

    expect($this->get('/status/summary.json?lang=en')->json('scheduled_maintenances'))->toHaveCount(1);
    $this->get('/status?lang=en')->assertSee('Visible notice')->assertDontSee('Hidden notice');
});

it('never rounds a non-perfect uptime up to 100', function (): void {
    $component = StatusFixtures::component('license_api');
    $component->daily()->create(['day' => now()->utc()->toDateString(), 'up_seconds' => 999_999, 'degraded_seconds' => 0, 'down_seconds' => 1, 'maintenance_seconds' => 0]);

    expect($this->get('/status/summary.json?lang=en')->json('components.0.uptime_90d'))->toBe('99.99');
});

it('provides JSON, Atom and RSS feeds with the right content types', function (): void {
    StatusFixtures::component('license_api');
    StatusFixtures::publicIncident(InstallationMonitor::factory()->down()->create());

    $json = $this->get('/status/summary.json?lang=en')->assertOk()->assertHeader('Content-Type', 'application/json; charset=UTF-8');
    expect($json->json('status.indicator'))->toBe('degraded')
        ->and($json->json('incidents.0.title'))->toBe('Service Outage')
        ->and(array_keys($json->json()))->toBe(['page', 'status', 'components', 'incidents', 'scheduled_maintenances']);

    $atom = $this->get('/status/feed.atom?lang=en')->assertOk()->assertHeader('Content-Type', 'application/atom+xml; charset=UTF-8')->getContent();
    $rss = $this->get('/status/feed.rss?lang=en')->assertOk()->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8')->getContent();

    expect(str_starts_with($atom, '<?xml'))->toBeTrue()->and(str_starts_with($rss, '<?xml'))->toBeTrue();
    expect(simplexml_load_string($atom))->not->toBeFalse()->and(simplexml_load_string($rss))->not->toBeFalse();
});

it('does not send CORS headers', function (): void {
    $this->get('/status/summary.json')->assertHeaderMissing('Access-Control-Allow-Origin');
});

it('does not start a session or set cookies on the public page', function (): void {
    $response = $this->get('/status?lang=en')->assertOk();

    expect($response->headers->getCookies())->toBe([]);
});

it('rate-limits the public page per IP', function (): void {
    for ($i = 0; $i < 120; $i++) {
        $this->get('/status')->assertOk();
    }

    $this->get('/status')->assertStatus(429);
});

it('answers rate-limited machine endpoints with JSON or plain text instead of the HTML error page', function (): void {
    for ($i = 0; $i < 120; $i++) {
        $this->get('/status/summary.json')->assertOk();
    }

    $this->get('/status/summary.json')->assertStatus(429)->assertHeader('Retry-After')->assertJsonStructure(['message']);
    $this->get('/status/feed.atom')->assertStatus(429)->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
});
