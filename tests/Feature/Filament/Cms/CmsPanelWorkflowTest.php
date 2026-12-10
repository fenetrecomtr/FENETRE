<?php

use App\Enums\Cms\PageKind;
use App\Enums\Cms\PublishStatus;
use App\Filament\Resources\Cms\Pages\Pages\CreatePage;
use App\Filament\Resources\Cms\Pages\Pages\EditPage;
use App\Filament\Resources\Cms\Redirects\Pages\CreateRedirect;
use App\Models\Cms\Page;
use App\Models\Cms\Redirect;
use App\Models\Cms\SeoMeta;
use App\Models\User;
use Livewire\Livewire;
use Tests\Feature\Cms\CmsFixtures;

beforeEach(function () {
    $this->actingAs(User::factory()->editor()->create());
});

it('creates a page with a default language title and SEO row', function () {
    Livewire::test(CreatePage::class)
        ->fillForm([
            'kind' => PageKind::Standard->value,
            'translations.tr.title' => 'Hakkimizda Deneme',
            'translations.tr.slug' => 'hakkimizda-deneme',
            'seo.tr.title' => 'SEO Baslik',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $page = Page::query()->latest('id')->firstOrFail();

    expect($page->translations()->where('locale', 'tr')->value('title'))->toBe('Hakkimizda Deneme')
        ->and($page->translations()->count())->toBe(1)
        ->and(SeoMeta::query()->where('seoable_id', $page->getKey())->where('locale', 'tr')->value('title'))->toBe('SEO Baslik');
});

it('requires the default language title', function () {
    Livewire::test(CreatePage::class)
        ->fillForm(['kind' => PageKind::Standard->value, 'translations.tr.title' => ''])
        ->call('create')
        ->assertHasFormErrors(['translations.tr.title']);
});

it('edits, publishes, schedules, unpublishes and archives one language', function () {
    $page = CmsFixtures::page(PageKind::Standard, ['tr' => 'akis'], published: false);

    $component = Livewire::test(EditPage::class, ['record' => $page->public_id])
        ->fillForm(['translations.tr.title' => 'Akis Guncel'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($page->translations()->where('locale', 'tr')->value('title'))->toBe('Akis Guncel');

    $component->callAction('publish', ['locale' => 'tr']);
    expect($page->translations()->where('locale', 'tr')->first()->status)->toBe(PublishStatus::Published);

    $component->callAction('unpublish', ['locale' => 'tr']);
    expect($page->translations()->where('locale', 'tr')->first()->status)->toBe(PublishStatus::Draft);

    $component->callAction('publish', ['locale' => 'tr', 'scheduled_at' => now()->addDay()->toDateTimeString()]);
    expect($page->translations()->where('locale', 'tr')->first()->status)->toBe(PublishStatus::Scheduled);

    $component->callAction('archive', ['locale' => 'tr']);
    expect($page->translations()->where('locale', 'tr')->first()->status)->toBe(PublishStatus::Archived);
});

it('does not publish a language that has no row', function () {
    $page = CmsFixtures::page(PageKind::Standard, ['tr' => 'bos'], published: false);

    Livewire::test(EditPage::class, ['record' => $page->public_id])
        ->callAction('publish', ['locale' => 'de']);

    expect($page->translations()->where('locale', 'de')->exists())->toBeFalse();
});

it('rejects a stale save when another editor changed the row', function () {
    $page = CmsFixtures::page(PageKind::Standard, ['tr' => 'kilit'], published: false);

    $component = Livewire::test(EditPage::class, ['record' => $page->public_id]);

    $row = $page->translations()->where('locale', 'tr')->first();
    $row->update(['title' => 'Baska Editor']);

    $component->fillForm(['translations.tr.title' => 'Benim Degisikligim'])->call('save');

    expect($page->translations()->where('locale', 'tr')->value('title'))->toBe('Baska Editor');
});

it('never offers delete for system pages', function () {
    $this->actingAs(User::factory()->owner()->create());

    $home = CmsFixtures::page(PageKind::Home, ['tr' => 'ana-sayfa']);

    expect($this->app['auth']->user()->can('delete', $home))->toBeFalse();

    Livewire::test(EditPage::class, ['record' => $home->public_id])->assertActionHidden('delete');
});

it('validates redirects and rejects loops and foreign targets', function () {
    $this->actingAs(User::factory()->owner()->create());

    Livewire::test(CreateRedirect::class)
        ->fillForm(['from_path' => 'eski', 'to_url' => 'https://evil.example/phish', 'status_code' => 301])
        ->call('create')
        ->assertHasFormErrors(['to_url']);

    Livewire::test(CreateRedirect::class)
        ->fillForm(['from_path' => 'eski', 'to_url' => '/eski/', 'status_code' => 301])
        ->call('create')
        ->assertHasFormErrors(['to_url']);

    // Aynı kaynak yol geçerli bir hedefle hata vermez: yukarıdaki hatalar yalnız hedef kurallarından gelir.
    Livewire::test(CreateRedirect::class)
        ->fillForm(['from_path' => 'eski', 'to_url' => '/yeni', 'status_code' => 301])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Redirect::query()->count())->toBe(1);
});
