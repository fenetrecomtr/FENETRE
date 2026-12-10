<?php

use App\Enums\Cms\PageKind;
use App\Enums\Cms\PublishStatus;
use App\Models\Cms\Menu;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Site\Publishing\PublishingService;
use App\Site\Routing\SiteUrlPolicy;
use Database\Seeders\CmsSiteSeeder;
use Database\Seeders\DatabaseSeeder;

it('turns an empty installation into a published public pages in every language', function () {
    $this->seed(CmsSiteSeeder::class);

    foreach (array_keys(config('locales.supported')) as $locale) {
        $policy = app(SiteUrlPolicy::class);

        $this->get($policy->path($locale))->assertOk();
        $this->get($policy->path($locale, trans('site.system_slugs.pricing', [], $locale)))->assertOk();
        $this->get($policy->path($locale, trans('site.system_slugs.contact', [], $locale)))->assertOk();

        foreach ([PageKind::Privacy, PageKind::Terms, PageKind::Cookies, PageKind::Kvkk] as $kind) {
            $this->get($policy->path($locale, trans('site.system_slugs.'.$kind->value, [], $locale)))->assertOk();
        }
    }

    expect(Menu::query()->count())->toBeGreaterThanOrEqual(5);
});

it('publishes exactly the seeded kinds and leaves editorial pages as drafts', function () {
    $this->seed(CmsSiteSeeder::class);

    foreach ([PageKind::Home, PageKind::Pricing, PageKind::Contact, PageKind::Privacy, PageKind::BlogIndex, PageKind::About, PageKind::ProductErp, PageKind::ProductCrm] as $kind) {
        expect(Page::query()->where('kind', $kind->value)->first()->translations()->where('status', PublishStatus::Published->value)->count())->toBe(5);
    }

    foreach ([PageKind::Impressum] as $kind) {
        expect(PageTranslation::query()->whereHas('page', fn ($query) => $query->where('kind', $kind->value))->where('status', PublishStatus::Published->value)->count())->toBe(0);
    }
});

it('is idempotent and never overwrites edited or withdrawn content', function () {
    $this->seed(CmsSiteSeeder::class);

    $home = Page::query()->where('kind', PageKind::Home->value)->first();
    $translation = $home->translations()->where('locale', 'tr')->first();
    $translation->forceFill(['blocks' => [['type' => 'rich_text', 'data' => ['body' => '<p>Düzenlenmiş</p>']]]])->save();

    // Yayından alınmış (geri çekilmiş) içerik de yeniden yayımlanmamalı.
    $withdrawn = $home->translations()->where('locale', 'en')->first();
    app(PublishingService::class)->unpublish($home, 'en');

    $this->seed(CmsSiteSeeder::class);

    expect($translation->refresh()->blocks[0]['data']['body'])->toBe('<p>Düzenlenmiş</p>')
        ->and($withdrawn->refresh()->status)->toBe(PublishStatus::Draft);
});

it('is part of the default database seeder', function () {
    // Yönetici hesabı ortam değişkenlerinden gelir; geliştiricinin .env dosyasına bağlı kalmamak için sahte değer atanır.
    config(['provisioning.admin.email' => 'owner@example.test', 'provisioning.admin.password' => 'Seeder-Test-Pass-1!']);

    $this->seed(DatabaseSeeder::class);

    $this->get('/')->assertOk();
});

it('fills the compare page with a compare table block in every language', function () {
    $this->seed(CmsSiteSeeder::class);

    $page = Page::query()->where('kind', PageKind::Compare->value)->first();

    foreach (array_keys(config('locales.supported')) as $locale) {
        $translation = $page->translations()->where('locale', $locale)->first();

        expect($translation->status)->toBe(PublishStatus::Published)
            ->and($translation->blocks[0]['type'])->toBe('compare_table')
            ->and($translation->blocks[0]['data']['title'])->toBe(trans('site_defaults.compare.title', [], $locale));
    }
});

it('refills a published compare page whose body was left empty', function () {
    $this->seed(CmsSiteSeeder::class);

    $page = Page::query()->where('kind', PageKind::Compare->value)->first();
    $page->translations()->where('locale', 'tr')->update(['blocks' => json_encode([])]);

    $this->seed(CmsSiteSeeder::class);

    expect($page->translations()->where('locale', 'tr')->first()->blocks[0]['type'])->toBe('compare_table');
});

it('never leaves a published page without a body unless its handler renders the content', function () {
    $this->seed(CmsSiteSeeder::class);

    $handlerRendered = [PageKind::ModulesIndex, PageKind::BlogIndex, PageKind::Faq, PageKind::Search, PageKind::NotFound];

    $empty = PageTranslation::query()
        ->where('status', PublishStatus::Published->value)
        ->with('page')
        ->get()
        ->filter(fn (PageTranslation $translation): bool => blank($translation->blocks) && ! in_array($translation->page->kind, $handlerRendered, true));

    expect($empty->map(fn (PageTranslation $t): string => $t->page->kind->value.'/'.$t->locale)->all())->toBe([]);
});
