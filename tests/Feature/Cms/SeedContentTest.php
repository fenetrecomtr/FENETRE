<?php

use App\Enums\Cms\PageKind;
use App\Enums\Cms\PublishStatus;
use App\Models\Cms\CatalogProfile;
use App\Models\Cms\FaqGroup;
use App\Models\Cms\Page;
use App\Models\Cms\Post;
use App\Models\Cms\PostTranslation;
use App\Models\Module;
use App\Site\Routing\RouteOutcome;
use App\Site\Routing\RouteResolver;
use App\Site\Routing\SiteUrlGenerator;
use App\Site\Routing\SiteUrlPolicy;
use App\Support\Media\MediaFolders;
use Database\Seeders\CmsContentSeeder;
use Database\Seeders\CmsSiteSeeder;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

beforeEach(fn () => Storage::fake(config('media-library.disk_name')));

/** Tohumlanan genel site içeriği: her dilde yayımlı, SEO dolu, yeniden çalıştırmaya güvenli. */
it('publishes rich home, ERP, CRM and about pages with SEO in every language', function () {
    $this->seed(CmsSiteSeeder::class);

    foreach ([PageKind::Home, PageKind::ProductErp, PageKind::ProductCrm, PageKind::About] as $kind) {
        $page = Page::query()->where('kind', $kind->value)->firstOrFail();

        expect($page->translations()->where('status', PublishStatus::Published->value)->count())->toBe(5);

        foreach (array_keys(config('locales.supported')) as $locale) {
            $seo = $page->seoFor($locale);
            expect($seo?->title)->not->toBeEmpty()
                ->and($seo?->description)->not->toBeEmpty()
                ->and($seo?->schema_type)->not->toBeEmpty();
        }
    }

    expect(Page::query()->where('kind', PageKind::Home->value)->first()->translationFor('en')->blocks)->toHaveCount(11);
});

it('seeds six published posts per language with category, tags and author', function () {
    $this->seed(CmsSiteSeeder::class);

    expect(Post::query()->count())->toBe(6)
        ->and(PostTranslation::query()->where('status', PublishStatus::Published->value)->count())->toBe(30);

    $post = Post::query()->with(['category', 'author', 'tags'])->first();
    expect($post->category)->not->toBeNull()->and($post->author)->not->toBeNull()->and($post->tags)->not->toBeEmpty();

    // Yazı sayfasını çizmek blog görevinin işleyicisine aittir; çekirdek yalnız adresin yol dizininde bulunduğunu doğrular.
    foreach (array_keys(config('locales.supported')) as $locale) {
        $translation = PostTranslation::query()->where('locale', $locale)->firstOrFail();
        $path = app(SiteUrlGenerator::class)->path($translation->post, $locale);

        expect($path)->not->toBeNull()
            ->and(app(RouteResolver::class)->resolve($locale, app(SiteUrlPolicy::class)->split($path)[1])->outcome)->toBe(RouteOutcome::Found);
    }
});

it('creates module profiles only for catalog modules that have content', function () {
    foreach (['hr', 'unknown_module'] as $key) {
        $module = new Module(['key' => $key, 'is_active' => true]);
        $module->setTranslations('name', ['tr' => $key, 'en' => $key]);
        $module->save();
    }

    $this->seed(CmsSiteSeeder::class);

    expect(CatalogProfile::query()->count())->toBe(1);
});

it('is idempotent and keeps edited content', function () {
    $this->seed(CmsSiteSeeder::class);

    $page = Page::query()->where('kind', PageKind::ProductErp->value)->firstOrFail();
    $page->translations()->where('locale', 'en')->update(['summary' => 'Edited by an editor']);

    $counts = [Post::query()->count(), FaqGroup::query()->count(), Page::query()->count()];
    $this->seed(CmsContentSeeder::class);

    expect([Post::query()->count(), FaqGroup::query()->count(), Page::query()->count()])->toBe($counts)
        ->and($page->translationFor('en')->fresh()->summary)->toBe('Edited by an editor');
});

it('places every seeded image in its folder with a meaningful name and alt text in every language', function () {
    $this->seed(CmsSiteSeeder::class);

    $disk = Storage::disk(config('media-library.disk_name'));
    $locales = array_keys(config('locales.supported'));
    $media = Media::query()->get();

    expect($media)->not->toBeEmpty();

    foreach ($media as $item) {
        $folder = $item->getCustomProperty('folder');

        expect(MediaFolders::isValid((string) $folder))->toBeTrue()
            ->and($item->getPathRelativeToRoot())->toBe($folder.'/'.$item->file_name)
            ->and($disk->exists($item->getPathRelativeToRoot()))->toBeTrue()
            ->and($item->file_name)->toMatch('/^[a-z][a-z0-9-]*\.svg$/');

        if ($item->model_type !== 'cms_screenshot') {
            foreach ($locales as $locale) {
                expect(trim((string) ($item->getCustomProperty('alt')[$locale] ?? '')))->not->toBeEmpty();
            }
        }
    }

    expect($media->pluck('custom_properties.folder')->unique()->all())->toContain('marka', 'ikon', 'kurumsal', 'hizmetler', 'erp-crm', 'referanslar', 'projeler', 'blog/erp-and-crm');
});

it('seeds the media library without duplicates on a second run', function () {
    $this->seed(CmsSiteSeeder::class);
    $count = Media::query()->count();

    $this->seed(CmsContentSeeder::class);

    expect(Media::query()->count())->toBe($count);
});
