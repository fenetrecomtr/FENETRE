<?php

use App\Enums\Cms\MenuKey;
use App\Enums\Cms\PageKind;
use App\Enums\Cms\PublishStatus;
use App\Models\Cms\Menu;
use App\Models\Cms\MenuItem;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Site\Publishing\StarterMenu;
use App\Site\Settings\SiteSettings;
use App\Support\Seo\SeoEpoch;
use Database\Seeders\CmsMenuSeeder;
use Database\Seeders\CmsSystemPagesSeeder;
use Tests\Feature\Site\Chrome\ChromeFixtures;

/* Ortak sayfa kabuğu: komut paleti, başlangıç menüsü, kısa sekme adları, müşteri girişi, onay tercihi, sosyal adlar. */

beforeEach(function (): void {
    $this->seed(CmsSystemPagesSeeder::class);
    PageTranslation::query()->with('page')->whereHas('page', fn ($query) => $query->where('is_system', true))
        ->get()->each(fn (PageTranslation $translation) => $translation->forceFill(['status' => PublishStatus::Published, 'published_at' => now()->subDay()])->save());
    $this->seed(CmsMenuSeeder::class);
    SeoEpoch::bump();
});

/** Dildeki ana sayfanın HTML'i. */
function chromeHome(string $locale = 'tr'): string
{
    return test()->get($locale === config('locales.default') ? '/' : "/{$locale}")->assertOk()->getContent();
}

it('builds the starter tree with a mega menu in every language', function (string $locale): void {
    $html = chromeHome($locale);

    foreach (['company', 'services', 'blog', 'contact'] as $key) {
        expect($html)->toContain(e(trans("site_chrome.starter.{$key}", [], $locale)));
    }

    expect($html)->toContain('data-kind="mega"');

    // Taslak referans ve proje sayfaları menüde görünmez (dilin kendi slug'ı ve sondaki eğik çizgiyle).
    foreach (['references', 'projects'] as $key) {
        expect($html)->not->toContain('href="'.ChromeFixtures::path($locale, (string) trans("site_chrome.starter_pages.{$key}.slug", [], $locale)).'"');
    }
})->with(['tr', 'en', 'de', 'fr', 'nl']);

it('opens empty draft pages for references and projects', function (): void {
    $pages = Page::query()->where('kind', PageKind::Standard)->with('translations')->get();

    expect($pages)->toHaveCount(2)
        ->and($pages->flatMap->translations->every(fn ($translation): bool => $translation->status === PublishStatus::Draft && $translation->blocks === []))->toBeTrue();
});

it('never touches a menu that already has items', function (): void {
    $menu = Menu::query()->where('key', MenuKey::Header->value)->firstOrFail();
    $menu->items()->whereNotNull('parent_id')->delete();
    $menu->items()->delete();
    $own = MenuItem::query()->create(['menu_id' => $menu->id, 'type' => 'url', 'url' => '/x', 'label' => ['tr' => 'Benim']]);

    $this->seed(CmsMenuSeeder::class);
    $this->artisan('site:starter-menu', ['--apply' => true])->assertSuccessful();

    expect($menu->items()->pluck('id')->all())->toBe([$own->id]);
});

it('writes the starter menu from the command only with the apply flag', function (): void {
    $menu = Menu::query()->where('key', MenuKey::Header->value)->firstOrFail();
    $menu->items()->whereNotNull('parent_id')->delete();
    $menu->items()->delete();

    $this->artisan('site:starter-menu')->assertSuccessful();
    expect($menu->items()->count())->toBe(0);

    $this->artisan('site:starter-menu', ['--apply' => true])->assertSuccessful();
    expect($menu->items()->count())->toBeGreaterThan(8)
        ->and(app(StarterMenu::class)->isNeeded())->toBeFalse()
        ->and(Page::query()->where('kind', PageKind::Standard)->count())->toBe(2);
});

it('prints one command palette and marks both search links as its triggers', function (): void {
    $html = chromeHome();

    expect(substr_count($html, 'class="ui-command-root'))->toBe(1)
        ->and(preg_match_all('/<a[^>]+data-ui-command-open/', $html))->toBe(2);
});

it('uses short tab names for system pages', function (string $locale): void {
    $tabs = (string) str(chromeHome($locale))->after('class="ui-tabbar')->before('</nav>');

    expect($tabs)->toContain('>'.e(trans('site_chrome.tab_labels.modules_index', [], $locale)).'<')
        ->toContain('>'.e(trans('site_chrome.tab_labels.about', [], $locale)).'<')
        ->toContain('>'.e(trans('site_chrome.tab_more', [], $locale)).'<');
})->with(['tr', 'en', 'de', 'fr', 'nl']);

it('falls back to the sign-in screen for the customer link', function (): void {
    expect(chromeHome())->toContain('href="/giris/"');
});

it('offers to reopen the consent choice only in banner mode', function (): void {
    $settings = app(SiteSettings::class);
    $settings->consent_mode = 'banner';
    $settings->save();

    expect(chromeHome())->toContain('data-consent-open');

    $settings->consent_mode = 'none';
    $settings->save();

    expect(chromeHome())->not->toContain('data-consent-open');
});

it('writes social network names the way the networks do', function (): void {
    $settings = app(SiteSettings::class);
    $settings->social_links = ['linkedin' => 'https://example.test/l', 'youtube' => 'https://example.test/y', 'my_network' => 'https://example.test/m'];
    $settings->save();

    expect(chromeHome())->toContain('LinkedIn')->toContain('YouTube')->toContain('My Network');
});

it('shows the language suggestion before first paint without any inline script', function (): void {
    $html = chromeHome();
    $banner = (int) strpos($html, 'class="ui-lang-suggest"');

    expect($banner)->toBeGreaterThan(0)
        ->and(strpos($html, 'boot/language-suggestion.js'))->toBeGreaterThan($banner)
        ->and($html)->toMatch('#<script src="[^"]+boot/language-suggestion\.js\?v=[0-9a-f]{12}" data-suggest-boot></script>#')
        ->and(file_exists(public_path('boot/language-suggestion.js')))->toBeTrue();
});
