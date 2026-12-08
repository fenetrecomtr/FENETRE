<?php

use App\Enums\Cms\PageKind;
use App\Models\User;
use App\Site\Preview\PreviewLinks;
use Tests\Feature\Cms\CmsFixtures;

beforeEach(function () {
    $this->page = CmsFixtures::page(PageKind::Standard, ['tr' => 'taslak'], published: false);
    $this->url = app(PreviewLinks::class)->url($this->page, 'tr');
});

it('rejects an unsigned or tampered preview link with 403', function () {
    $path = parse_url($this->url, PHP_URL_PATH);

    $this->get($path)->assertForbidden();
    $this->get($this->url.'x')->assertForbidden();
});

it('sends guests with a valid signature to the panel login', function () {
    $this->get($this->url)->assertRedirect(route('filament.admin.auth.login'));
});

it('forbids a signed-in user without edit permission', function () {
    $this->actingAs(User::factory()->create(['is_active' => true]))->get($this->url)->assertForbidden();
});

it('renders the draft for an editor with noindex and no-store headers while the public url stays 404', function () {
    $editor = User::factory()->editor()->create(['is_active' => true]);

    $response = $this->actingAs($editor)->get($this->url)->assertOk();

    expect((string) $response->headers->get('Cache-Control'))->toContain('no-store')->toContain('private')
        ->and($response->headers->get('X-Robots-Tag'))->toContain('noindex')
        ->and($response->getContent())->toContain('Taslak');

    $this->get('/taslak/')->assertNotFound();
});

it('expires after the configured lifetime', function () {
    $editor = User::factory()->editor()->create(['is_active' => true]);

    $this->travel((int) config('site.preview_ttl_minutes') + 1)->minutes();

    $this->actingAs($editor)->get($this->url)->assertForbidden();
});

it('previews a language without a published row only when the translation exists', function () {
    $editor = User::factory()->editor()->create(['is_active' => true]);

    $this->actingAs($editor)->get(app(PreviewLinks::class)->url($this->page, 'de'))->assertNotFound();
});
