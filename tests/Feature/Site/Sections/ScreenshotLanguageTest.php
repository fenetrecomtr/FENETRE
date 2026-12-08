<?php

use App\Enums\Cms\PageKind;
use App\Models\Cms\Screenshot;
use Database\Seeders\CmsSiteSeeder;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Site\SiteFixtures;

/*
| Ekran görüntüsü metinleri dil geri düşüşü yapmaz: dilde altyazı yoksa basılmaz, alternatif metin o dilin genel metnidir.
*/

beforeEach(fn () => Storage::fake(config('media-library.disk_name')));

it('prints no caption of another language and falls back to a localized alt text', function () {
    $screenshot = Screenshot::factory()->create(['caption' => ['tr' => 'Yalnız Türkçe altyazı'], 'alt' => ['tr' => 'Yalnız Türkçe metin']]);
    $screenshot->addMediaFromString(file_get_contents(base_path('tests/Fixtures/seed/legacy-screen.svg')))
        ->usingFileName('screen.svg')->toMediaCollection(Screenshot::MEDIA_COLLECTION);
    SiteFixtures::everywhere(PageKind::About, 'about', [['type' => 'screenshot_gallery', 'data' => ['screenshot_ids' => [$screenshot->getKey()]]]]);

    $english = $this->get('/en/about/')->assertOk()->getContent();

    expect($english)->toContain('alt="'.trans('site_sections_marketing.screenshot_alt', [], 'en').'"')
        ->not->toContain('Yalnız Türkçe')
        ->and($this->get('/about/')->getContent())->toContain('Yalnız Türkçe altyazı');
});

it('seeds every screenshot with caption and alternative text in every language', function () {
    $this->seed(CmsSiteSeeder::class);
    $screenshots = Screenshot::query()->get();

    expect($screenshots)->not->toBeEmpty();

    foreach ($screenshots as $screenshot) {
        foreach (array_keys(config('locales.supported')) as $locale) {
            foreach (['caption', 'alt'] as $field) {
                expect(trim((string) $screenshot->getTranslation($field, $locale, false)))->not->toBeEmpty("{$screenshot->key} {$field} {$locale}");
            }
        }
    }
});
