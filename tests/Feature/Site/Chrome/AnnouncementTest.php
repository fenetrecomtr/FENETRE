<?php

use App\Enums\Cms\PageKind;
use App\Site\Rendering\Chrome\AnnouncementBoot;
use App\Site\Rendering\Chrome\ChromeStateWatcher;
use App\Site\Settings\SiteSettings;
use App\Support\Seo\SeoEpoch;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Tests\Feature\Site\SiteFixtures;

/*
| Duyuru bandı: panelden açılır, tarih aralığı ve dile göre görünür, kapatılabilir; zamanla değişen çıktı sayfa önbelleğini
| zamanlayıcı yoluyla geçersiz kılar.
*/

/** @param  array<string, mixed>  $overrides */
function setAnnouncement(array $overrides = []): void
{
    $settings = app(SiteSettings::class);
    $settings->announcement = [
        'enabled' => true, 'text' => ['tr' => 'Yeni sürüm yayında', 'en' => 'New release is live'], 'url' => null,
        'starts_at' => null, 'ends_at' => null, 'dismissible' => false, ...$overrides,
    ];
    $settings->save();
}

beforeEach(function () {
    SiteFixtures::everywhere(PageKind::Home, '');
});

it('shows the announcement text of the page language, with a link and a dismiss button when configured', function () {
    setAnnouncement(['url' => 'https://dis.example.org/duyuru', 'dismissible' => true]);

    $tr = $this->get('/')->getContent();
    $en = $this->get('/en/')->getContent();

    expect($tr)->toContain('ui-announcement')->toContain('Yeni sürüm yayında')
        ->toContain('href="https://dis.example.org/duyuru"')->toContain('rel="noopener noreferrer"')
        ->toContain('data-announcement-dismiss')->toContain('data-announcement-id=')
        ->toContain(__('site_chrome.announcement.dismiss', [], 'tr'))
        ->and($en)->toContain('New release is live')->not->toContain('Yeni sürüm yayında')
        ->toContain(__('site_chrome.announcement.dismiss', [], 'en'));
});

it('is visible without scripts: only the dismiss button waits for them, keeping its place', function () {
    setAnnouncement(['dismissible' => true]);

    $html = $this->get('/')->getContent();
    preg_match('#<div class="ui-announcement"[^>]*>#', $html, $root);

    expect($html)->toContain('Yeni sürüm yayında')
        ->and($root[0])->not->toContain('hidden')
        ->and($html)->toMatch('#<button[^>]*data-announcement-dismiss[^>]*data-pending="true"#')
        ->not->toMatch('#<button[^>]*data-announcement-dismiss[^>]*\shidden[\s=>]#');
});

it('hides a dismissed announcement before first paint with a head script the policy allows by hash', function () {
    config(['ops.security_headers.csp_public' => 'enforce']);
    setAnnouncement(['dismissible' => true]);

    $response = $this->get('/')->assertOk();
    $html = $response->getContent();
    $head = Str::before($html, '</head>');

    expect(preg_match('#<script data-announcement-boot="([^"]+)">(.*?)</script>#s', $head, $boot))->toBe(1);
    preg_match('#data-announcement-id="([^"]+)"#', $html, $bar);

    $hash = "'sha256-".base64_encode(hash('sha256', $boot[2], true))."'";
    $policy = (string) $response->headers->get('Content-Security-Policy');

    expect($boot[1])->toBe($bar[1])
        ->and($boot[0])->not->toContain('defer')->not->toContain('type="module"')->not->toContain('nonce=')
        ->and($policy)->toMatch('#script-src [^;]*'.preg_quote($hash, '#').'#')
        ->not->toMatch("#script-src[^;]*'unsafe-inline'#");
});

it('prints no head script unless a dismissible announcement is shown', function (array $override) {
    setAnnouncement($override);

    expect($this->get('/')->assertOk()->getContent())->not->toContain('data-announcement-boot');
})->with([
    'not dismissible' => [['dismissible' => false]],
    'disabled' => [['dismissible' => true, 'enabled' => false]],
]);

it('serves identical cached HTML whatever the visitor cookies are, so dismissal never splits the page cache', function () {
    config(['site.page_cache.enabled' => true, 'site.page_cache.store' => 'array', 'ops.security_headers.csp_public' => 'enforce']);
    Cache::store('array')->flush();
    setAnnouncement(['dismissible' => true]);

    $first = $this->get('/');
    $second = $this->withUnencryptedCookie('site_consent', 'granted')->get('/');

    expect($second->headers->get('X-Page-Cache'))->toBe('hit')
        ->and($second->getContent())->toBe($first->getContent())->toContain('data-announcement-boot')
        ->and($second->headers->get('Content-Security-Policy'))->toBe($first->headers->get('Content-Security-Policy'))
        ->toContain(AnnouncementBoot::cspSource())
        ->and((string) $second->headers->get('Vary'))->not->toContain('Cookie')
        ->and($second->headers->getCookies())->toBe([]);
});

it('keeps the head script, the component and the stylesheet on the same storage key and markers', function () {
    $component = (string) file_get_contents(resource_path('js/ds/navigation.js'));
    $styles = (string) file_get_contents(resource_path('css/ds/components/navigation.css'));

    expect(AnnouncementBoot::script())->toContain("'ds:announcement-dismissed'")->toContain('data-announcement-dismissed')
        ->not->toContain('</')
        ->and($component)->toContain("'ds:announcement-dismissed'")->toContain("removeAttribute('data-pending')")
        ->and($styles)->toContain(':root[data-announcement-dismissed] .ui-announcement')->toContain('.ui-announcement-dismiss[data-pending]');
});

it('prints no dismiss button for a non-dismissible announcement', function () {
    setAnnouncement();

    expect($this->get('/')->getContent())->toContain('ui-announcement')->not->toContain('data-announcement-dismiss');
});

it('hides the announcement when disabled, outside its window, or without text for the language', function (array $override, string $path) {
    setAnnouncement($override);

    expect($this->get($path)->assertOk()->getContent())->not->toContain('ui-announcement');
})->with([
    'disabled' => [['enabled' => false], '/'],
    'not started' => [fn () => ['starts_at' => now()->addDay()->toDateTimeString()], '/'],
    'ended' => [fn () => ['ends_at' => now()->subMinute()->toDateTimeString()], '/'],
    'no text in language' => [['text' => ['tr' => 'Sadece Türkçe']], '/en/'],
]);

it('changes the dismissal id when the announcement text changes so visitors see the new one again', function () {
    setAnnouncement(['dismissible' => true]);
    preg_match('#data-announcement-id="([^"]+)"#', $this->get('/')->getContent(), $first);

    setAnnouncement(['dismissible' => true, 'text' => ['tr' => 'Başka duyuru']]);
    preg_match('#data-announcement-id="([^"]+)"#', $this->get('/')->getContent(), $second);

    expect($first[1])->not->toBe($second[1]);
});

it('invalidates cached pages when the announcement window ends, through the scheduled watcher', function () {
    config(['site.page_cache.enabled' => true, 'site.page_cache.store' => 'array']);
    Cache::store('array')->flush();
    setAnnouncement(['ends_at' => now()->addHour()->toDateTimeString()]);
    app(ChromeStateWatcher::class)->sync();

    $this->get('/');
    $cached = $this->get('/');

    expect($cached->headers->get('X-Page-Cache'))->toBe('hit')->and($cached->getContent())->toContain('Yeni sürüm yayında');

    $this->travel(2)->hours();

    // Panelde kayıt değişmedi: önbellek bayat duyuruyu sunmaya devam eder, ta ki zamanlayıcı durumu fark edene dek.
    expect($this->get('/')->getContent())->toContain('Yeni sürüm yayında');

    $before = SeoEpoch::current();

    expect(app(ChromeStateWatcher::class)->sync())->toBeTrue()
        ->and(SeoEpoch::current())->toBeGreaterThan($before);

    $fresh = $this->get('/');

    expect($fresh->headers->get('X-Page-Cache'))->toBe('miss')->and($fresh->getContent())->not->toContain('ui-announcement');
    expect(app(ChromeStateWatcher::class)->sync())->toBeFalse();
});

it('registers the watcher on the scheduler every minute', function () {
    $events = collect(app(Schedule::class)->events())->filter(fn ($event): bool => $event->description === 'site-chrome-time-state');

    expect($events)->toHaveCount(1)->and($events->first()->expression)->toBe('* * * * *');
});
