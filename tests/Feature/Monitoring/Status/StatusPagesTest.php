<?php

use App\Enums\Monitoring\HealthState;
use App\Models\Monitoring\ComponentSubscriber;
use App\Models\Monitoring\InstallationMonitor;
use App\Models\Monitoring\MonitoringIncident;
use App\Services\Monitoring\Status\StatusCache;
use App\Services\Monitoring\Status\Subscriptions\StatusMail;
use App\Services\Monitoring\Status\Subscriptions\SubscriberStatus;
use App\Services\Monitoring\Status\Subscriptions\SubscriptionService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Monitoring\Status\StatusFixtures;

require_once __DIR__.'/StatusFixtures.php';

/*
| Durum sitesinin yeni tasarım sistemiyle çizimi: özet şeridi sayıları, 90 günlük çubuklar ve tablo yedeği, olay ayrıntısı,
| abonelik sayfaları, önbellek/dizinleme başlıkları ve beş dil. Veri gizliliği ve besleme çıktıları `StatusPageTest`te sınanır.
*/

beforeEach(function (): void {
    StatusFixtures::enable();
    Cache::flush();
    Mail::fake();
});

it('counts components per public status in the summary strip', function (): void {
    StatusFixtures::component('web_one');
    StatusFixtures::component('web_two');
    StatusFixtures::component('api_down', HealthState::Down);
    StatusFixtures::component('api_slow', HealthState::Degraded);
    StatusFixtures::component('api_flapping', HealthState::Flapping);
    StatusFixtures::component('db_maintenance', HealthState::Maintenance);

    $html = $this->get('/status?lang=en')->assertOk()->getContent();

    preg_match_all('/class="ui-stat-label">.*?<span>(.*?)<\/span>.*?<dd class="ui-stat-value">(\d+)<\/dd>/s', $html, $matches, PREG_SET_ORDER);
    $counts = collect($matches)->mapWithKeys(fn (array $match): array => [$match[1] => (int) $match[2]])->all();

    expect($counts)->toBe([
        'Operational' => 2,
        'Degraded Performance' => 2,
        'Partial Outage' => 0,
        'Major Outage' => 1,
        'Under Maintenance' => 1,
    ]);
});

it('never shows a status by colour alone: every badge carries an icon and a label', function (): void {
    StatusFixtures::component('api_down', HealthState::Down);

    $html = $this->get('/status?lang=en')->getContent();

    expect($html)->toContain('data-variant="destructive"')
        ->and($html)->toContain('Major Outage')
        ->and(preg_match('/<span class="ui-badge"[^>]*data-variant="destructive"[^>]*>\s*<svg/s', $html))->toBe(1);
});

it('renders 90 day bars with an accessible table listing only the troubled days', function (): void {
    $component = StatusFixtures::component('license_api');
    $component->daily()->create(['day' => now()->utc()->subDays(3)->toDateString(), 'up_seconds' => 80_000, 'degraded_seconds' => 0, 'down_seconds' => 3_600, 'maintenance_seconds' => 0]);

    $html = $this->get('/status?lang=en')->assertOk()->getContent();

    expect(substr_count($html, 'class="ui-tracker-day" data-state="'))->toBe(90)
        ->and($html)->toContain('<ol class="ui-tracker-list" tabindex="0"')
        ->and($html)->toContain('Daily status for the last 90 days')
        ->and($html)->toContain('Issues were recorded on 1 of the last 90 days.')
        ->and($html)->toContain('Daily Details')
        ->and($html)->toContain('60 min');
});

it('says so when no downtime was recorded instead of printing an empty table', function (): void {
    StatusFixtures::component('license_api');

    $this->get('/status?lang=en')->assertOk()->assertSee('No downtime was recorded in the last 90 days.');
});

it('lists open incidents and maintenance announcements and links to the incident page', function (): void {
    $incident = StatusFixtures::publicIncident(InstallationMonitor::factory()->down()->create());
    StatusFixtures::publicMaintenance('Database upgrade.', active: true);

    $this->get('/status?lang=en')->assertOk()
        ->assertSee('Service Outage')
        ->assertSee('Database upgrade.')
        ->assertSee('Maintenance in Progress')
        ->assertSee(route('status.incident', ['incident' => $incident->public_id, 'lang' => 'en']), false);
});

it('shows the incident update timeline and answers 404 for unpublished incidents', function (): void {
    $incident = StatusFixtures::publicIncident(InstallationMonitor::factory()->down()->create(), 'We are looking into it.');
    $hidden = MonitoringIncident::factory()->create(['monitor_id' => InstallationMonitor::factory()->down()->create()->id, 'is_public' => false]);

    $this->get(route('status.incident', ['incident' => $incident->public_id, 'lang' => 'en']))
        ->assertOk()
        ->assertSee('We are looking into it.')
        ->assertSee('Investigating');

    $this->get(route('status.incident', ['incident' => $hidden->public_id]))->assertNotFound();
});

it('is session-less, cookie-less, indexable and short-cached with a stable ETag', function (): void {
    StatusFixtures::component('license_api');

    $first = $this->get('/status?lang=en')->assertOk();
    $second = $this->get('/status?lang=en')->assertOk();

    expect($first->headers->getCookies())->toBe([])
        ->and($first->headers->get('Cache-Control'))->toContain('public')->toContain('max-age='.StatusCache::TTL_SECONDS)
        ->and($first->headers->get('ETag'))->not->toBeNull()
        ->and($first->headers->get('ETag'))->toBe($second->headers->get('ETag'))
        ->and($first->headers->get('X-Robots-Tag'))->toBeNull()
        ->and($first->getContent())->not->toContain('name="robots" content="noindex')
        // Önbelleğe giren gövdede istek başına nonce'a bağlı Vite bağlantısı bulunmaz (stil dosyaları 'self' ile izinlidir).
        ->and($first->getContent())->not->toMatch('/<link\b[^>]*\bnonce=/');

    $this->get('/status?lang=en', ['If-None-Match' => $first->headers->get('ETag')])->assertStatus(304);
});

it('renders the page in every supported language', function (string $locale, string $title, string $headline): void {
    StatusFixtures::component('license_api');

    $this->get('/status?lang='.$locale)
        ->assertOk()
        ->assertHeader('Content-Language', $locale)
        ->assertSee('<html lang="'.$locale.'"', false)
        ->assertSee($title)
        ->assertSee($headline);
})->with([
    ['tr', 'Sistem Durumu', 'Tüm sistemler çalışıyor.'],
    ['en', 'System Status', 'All systems are operational.'],
    ['de', 'Systemstatus', 'Alle Systeme laufen einwandfrei.'],
    ['fr', 'État du système', 'Tous les systèmes fonctionnent normalement.'],
    ['nl', 'Systeemstatus', 'Alle systemen werken naar behoren.'],
]);

it('renders the subscribe form with a honeypot and no CSRF token', function (): void {
    $html = $this->get('/status?lang=en')->assertOk()->getContent();

    expect($html)->toContain('action="'.route('status.subscription.store', ['lang' => 'en']).'"')
        ->and($html)->toContain('name="website"')
        ->and($html)->not->toContain('name="_token"');
});

it('shows the received page without caching it', function (): void {
    $response = $this->get(route('status.subscription.received', ['lang' => 'en']))->assertOk()->assertSee('Check Your Email');

    expect($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->get('X-Robots-Tag'))->toBe('noindex, nofollow');
});

it('shows a confirm button page on GET and changes nothing until the button posts', function (): void {
    app(SubscriptionService::class)->request('reader@example.com', 'en');
    $subscriber = ComponentSubscriber::query()->sole();
    $url = app(SubscriptionService::class)->confirmUrl($subscriber);

    $this->get($url)->assertOk()->assertSee('Confirm Your Subscription')->assertSee('method="post"', false);
    expect($subscriber->fresh()->status)->toBe(SubscriberStatus::Pending);

    $this->post($url)->assertOk()->assertSee('Subscription Confirmed');
    expect($subscriber->fresh()->status)->toBe(SubscriberStatus::Confirmed);
});

it('tells the visitor when a confirmation could not be completed', function (): void {
    app(SubscriptionService::class)->request('reader@example.com', 'en');
    $subscriber = ComponentSubscriber::query()->sole();
    $url = app(SubscriptionService::class)->confirmUrl($subscriber);
    app(SubscriptionService::class)->unsubscribe($subscriber);

    $this->post($url)->assertOk()->assertSee('Confirmation Not Completed');
});

it('unsubscribes through the page button and answers the one-click POST', function (): void {
    app(SubscriptionService::class)->request('reader@example.com', 'en');
    $subscriber = ComponentSubscriber::query()->sole();
    app(SubscriptionService::class)->confirm($subscriber);
    $url = app(SubscriptionService::class)->unsubscribeUrl($subscriber->fresh());

    $this->get($url)->assertOk()->assertSee('Unsubscribe');
    expect($subscriber->fresh()->status)->toBe(SubscriberStatus::Confirmed);

    $this->post($url, ['List-Unsubscribe' => 'One-Click'])->assertOk();
    expect($subscriber->fresh()->status)->toBe(SubscriberStatus::Unsubscribed);
});

it('renders an error page with status 422 for an invalid address', function (): void {
    $this->post('/status/subscriptions?lang=en', ['email' => 'not-an-address'])
        ->assertStatus(422)
        ->assertSee('Subscription Not Saved');
});

it('renders the status e-mails with the shared mail theme and escapes incident text', function (): void {
    app(SubscriptionService::class)->request('reader@example.com', 'en');
    $subscriber = ComponentSubscriber::query()->sole();
    $incident = StatusFixtures::publicIncident(InstallationMonitor::factory()->down()->create(), 'See [link](https://evil.example) now');

    $confirm = (new StatusMail($subscriber, StatusMail::CONFIRM))->render();
    $notice = (new StatusMail($subscriber, StatusMail::INCIDENT_PUBLISHED, $incident->public_id))->render();

    expect($confirm)->toContain('Confirm Subscription')->toContain('confirm')
        ->and($notice)->toContain('See [link](https://evil.example) now')->not->toContain('href="https://evil.example"')
        ->and($notice)->toContain('Unsubscribe');
});

it('ignores an array-shaped lang parameter instead of failing', function (): void {
    $this->get('/status?lang[]=en')->assertOk();
});

it('falls back to the site default locale when the browser sends no matching language', function (): void {
    config(['locales.default' => 'de']);

    $this->withHeaders(['Accept-Language' => 'ja'])->get('/status')->assertOk();

    expect(app()->getLocale())->toBe('de');
});
