<?php

use App\Models\SeoTextFile;
use App\Models\User;
use App\Settings\GeneralSettings;
use App\Settings\SeoSettings;
use App\Support\Seo\Enums\TextFileMode;

it('serves the fixed files with the correct content type and caching headers', function (string $path) {
    $response = $this->get('/'.$path);

    $response->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Cache-Control')
        ->assertHeader('ETag');

    expect($response->headers->getCookies())->toBe([])
        ->and($response->headers->get('Cache-Control'))->toContain('public', 'max-age=3600');
})->with(['robots.txt', 'llms.txt', 'llms-full.txt', 'humans.txt']);

it('answers 304 when the ETag matches', function () {
    $etag = $this->get('/robots.txt')->headers->get('ETag');

    $this->get('/robots.txt', ['If-None-Match' => $etag])->assertStatus(304);
});

it('answers 304 for a matching If-Modified-Since', function () {
    $lastModified = $this->get('/robots.txt')->headers->get('Last-Modified');

    $this->get('/robots.txt', ['If-Modified-Since' => $lastModified])->assertStatus(304);
});

it('returns 404 for disabled files and unregistered paths', function () {
    $this->get('/ads.txt')->assertNotFound();
    $this->get('/.well-known/security.txt')->assertNotFound();
    $this->get('/secret.txt')->assertNotFound();
    $this->get('/..%2f.env.txt')->assertNotFound();
});

/** security.txt'yi geçerli alanlarla yayına alır; süre verilmezse 6 ay sonrasına ayarlanır. */
function publishSecurityTxt(?string $expires = null): void
{
    $settings = app(SeoSettings::class);
    $settings->security_contacts = ['security@example.com'];
    $settings->security_expires = $expires ?? now()->addMonths(6)->toDateString();
    $settings->save();
    SeoTextFile::where('key', 'security')->first()->update(['is_enabled' => true]);
}

it('redirects /security.txt to the well-known location on the configured site address once published', function () {
    $general = app(GeneralSettings::class);
    $general->site_url = 'https://site.example.test/';
    $general->save();
    publishSecurityTxt();

    $this->get('http://evil.example/security.txt')
        ->assertStatus(301)
        ->assertRedirect('https://site.example.test/.well-known/security.txt');
});

it('answers 404 instead of redirecting /security.txt while the file is not published', function () {
    // Kapalı (varsayılan).
    $this->get('/security.txt')->assertNotFound();

    // Etkin ama süresi dolmuş.
    publishSecurityTxt(now()->subDay()->toDateString());
    $this->get('/security.txt')->assertNotFound();
    $this->get('/.well-known/security.txt')->assertNotFound();

    // Süre yenilenince yönlendirme geri gelir.
    $settings = app(SeoSettings::class);
    $settings->security_expires = now()->addMonths(3)->toDateString();
    $settings->save();
    $this->get('/security.txt')->assertStatus(301);
});

it('serves custom files that were added from the panel and nothing from disk', function () {
    SeoTextFile::register(['key' => 'custom', 'path' => 'brand.txt', 'title' => 'brand.txt', 'mode' => TextFileMode::Manual, 'content_before' => "Hello\r\nWorld"]);

    $this->get('/brand.txt')->assertOk()->assertSee("Hello\nWorld", false);
});

it('serves new content after a save through the version based cache key', function () {
    expect($this->get('/robots.txt')->getContent())->not->toContain('# edited');

    $file = SeoTextFile::where('path', 'robots.txt')->first();
    $file->update(['content_before' => '# edited']);

    $this->get('/robots.txt')->assertSee('# edited', false);
    expect($file->refresh()->version)->toBe(2);
});

it('reflects settings changes in generated files without manual cache clearing', function () {
    $this->get('/robots.txt')->assertDontSee("User-agent: GPTBot\nDisallow: /\n", false)->assertSee('User-agent: OAI-SearchBot', false);

    $settings = app(SeoSettings::class);
    $settings->ai_crawlers = ['GPTBot' => 'disallow'];
    $settings->save();

    $this->get('/robots.txt')->assertSee("User-agent: GPTBot\nDisallow: /", false);
});

it('serves security.txt once enabled with the required fields', function () {
    $settings = app(SeoSettings::class);
    $settings->security_contacts = ['security@example.com'];
    $settings->security_expires = now()->addMonths(6)->toDateString();
    $settings->save();
    SeoTextFile::where('key', 'security')->first()->update(['is_enabled' => true]);

    $this->get('/.well-known/security.txt')
        ->assertOk()
        ->assertSee('Contact: mailto:security@example.com', false)
        ->assertSee('Expires: ', false)
        ->assertSee('Canonical: ', false);
});

it('does not require a session or csrf token', function () {
    $this->actingAs(User::factory()->owner()->create());

    expect($this->get('/robots.txt')->headers->getCookies())->toBe([]);
});
