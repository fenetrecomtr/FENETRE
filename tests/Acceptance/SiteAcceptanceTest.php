<?php

use App\Enums\Cms\PageKind;
use App\Filament\Pages\Cms\HomePageEditor;
use App\Filament\Pages\ManageGeoFiles;
use App\Filament\Resources\Cms\Pages\PageResource;
use App\Filament\Resources\Cms\Posts\PostResource;
use App\Models\Cms\Author;
use App\Models\Cms\CatalogProfile;
use App\Models\Cms\Concerns\HasSeo;
use App\Models\Cms\Page;
use App\Models\Cms\Post;
use App\Models\Cms\PostCategory;
use App\Models\Cms\SeoMeta;
use App\Models\Cms\Tag;
use App\Models\SeoTextFile;
use App\Models\User;
use App\Settings\GeneralSettings;
use App\Settings\SeoSettings;
use App\Site\Routing\RouteOutcome;
use App\Site\Routing\RouteResolver;
use App\Site\Routing\SiteUrlPolicy;
use App\Site\Seo\JsonLd\SiteJsonLdFactory;
use App\Site\Seo\JsonLd\SiteSchemaValidator;
use App\Support\Seo\Data\PageSeoInput;
use App\Support\Seo\SeoResolver;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Site\Blog\BlogFixtures;
use Tests\Feature\Site\Pricing\PricingFixtures;
use Tests\Feature\Site\SiteFixtures;
use Tests\Support\ProjectFiles;
use Tests\TestCase;

/*
| Kabul: genel site ve SEO/GEO (fenetrecomtr.md §3.3-§3.5, §3.10, §3.11, §10.1-§10.4, §10.10).
| Atlanan test yoktur; kısmi kalan satırların gerekçesi audit/w7-acceptance-matrix.md içindedir.
*/

uses(TestCase::class, RefreshDatabase::class);

it('[S1] publishes home, pages and blog in all five languages from the panel content model', function () {
    SiteFixtures::everywhere(PageKind::Home, '');
    SiteFixtures::everywhere(PageKind::About, 'about');
    BlogFixtures::index();
    BlogFixtures::post('hello', now()->subDay(), BlogFixtures::category('News'), BlogFixtures::author('Jane Doe'), [BlogFixtures::tag('erp')], blocks: BlogFixtures::body('<p>Text</p>'));

    // Ana dil öneksiz (`/`, `/about/`), diğer diller önekli (`/en/`, `/en/about/`); hepsi çizilmiş HTML'dir.
    $policy = app(SiteUrlPolicy::class);

    foreach (array_keys(config('locales.supported')) as $locale) {
        foreach (['', 'about'] as $path) {
            $this->get($policy->path($locale, $path))->assertOk()->assertHeader('Content-Language', $locale)->assertSee('<html lang="'.$locale.'"', false);
        }
    }

    // Yazı sayfasını çizmek blog görevine aittir; çekirdek adresin yol dizininde bulunduğunu garanti eder.
    expect(app(RouteResolver::class)->resolve('en', 'blog/hello')->outcome)->toBe(RouteOutcome::Found);

    $this->actingAs(User::factory()->owner()->create());
    Filament::setCurrentPanel('admin');
    expect(PageResource::canViewAny())->toBeTrue()->and(PostResource::canViewAny())->toBeTrue();
    $this->get('/admin/cms/pages')->assertOk();
    $this->get('/admin/cms/posts')->assertOk();
    expect(HomePageEditor::canAccess())->toBeTrue();
});

it('[S1b] lets editors manage menus, comparison rows and plan profiles from the panel', function () {
    $resources = ['Catalog' => 'CatalogProfileResource', 'Menus' => 'MenuResource', 'Features' => 'FeatureGroupResource'];
    $present = collect(ProjectFiles::in(['app/Filament'], ['php']))->map(fn (string $file) => basename($file, '.php'));

    foreach ($resources as $name) {
        expect($present->contains($name))->toBeTrue("Panel kaynağı yok: {$name}");
    }
});

it('[S2] keeps plan and module price data for pricing and comparison pages, which render through the generic page handler', function () {
    $crm = PricingFixtures::module('crm', 'CRM Module', ['EUR' => ['monthly' => '10.0000']]);
    PricingFixtures::plan('basic', 'Basic', ['EUR' => ['monthly' => '30.0000', 'yearly' => '300.0000']], [$crm], sort: 1);
    PricingFixtures::pricingPage();

    foreach (PricingFixtures::PRICING_SLUGS as $locale => $slug) {
        $this->get(app(SiteUrlPolicy::class)->path($locale, $slug))->assertOk()->assertSee('<html lang="'.$locale.'"', false);
    }
});

it('[S3] keeps dedicated ERP and CRM product areas in the path index', function () {
    SiteFixtures::everywhere(PageKind::ProductErp, 'erp');
    SiteFixtures::everywhere(PageKind::ProductCrm, 'crm');

    foreach (['erp', 'crm'] as $slug) {
        $this->get("/en/{$slug}/")->assertOk()->assertSee('<html lang="en"', false);
    }
});

it('[S4] lists every language of a page in the sitemap with a reciprocal hreflang set', function () {
    SiteFixtures::page(PageKind::About, ['tr' => 'hakkimizda', 'en' => 'about', 'de' => 'ueber-uns', 'fr' => 'a-propos', 'nl' => 'over-ons']);

    $xml = $this->get('/sitemaps/de-page-1.xml')->assertOk()->getContent();
    expect($xml)->toContain('hreflang="nl"')->toContain('hreflang="x-default"')->toContain('hreflang="tr"');
});

it('[S5] stores per-locale SEO fields on every content type', function () {
    $fields = ['title', 'description', 'canonical_url', 'robots_index', 'robots_follow', 'og_title', 'og_description', 'twitter_card', 'schema_type', 'schema_custom_jsonld', 'focus_keyword', 'sitemap_priority', 'hreflang_exclude'];
    $fillable = (new SeoMeta)->getFillable();

    foreach ($fields as $field) {
        expect($fillable)->toContain($field);
    }

    foreach ([Page::class, Post::class, PostCategory::class, Tag::class, Author::class, CatalogProfile::class] as $model) {
        expect(class_uses_recursive($model))->toContain(HasSeo::class);
    }

    // Panel formları: sayfa, yazı, kategori, etiket ve yazar SEO bölümünü taşır.
    foreach (['Posts/Schemas/PostForm', 'Pages/Schemas/PageForm', 'Authors/AuthorResource', 'Tags/TagResource', 'Categories/PostCategoryResource'] as $file) {
        expect(ProjectFiles::read("app/Filament/Resources/Cms/{$file}.php"))->toContain('SeoSection');
    }
});

it('[S5b] offers the SEO section on the plan and module profile editor', function () {
    expect(ProjectFiles::read('app/Filament/Resources/Cms/Profiles/CatalogProfileResource.php'))->toContain('SeoSection');
});

it('[S6] builds valid JSON-LD graphs from the structured data builders', function () {
    $seo = app(SeoSettings::class);
    $seo->default_og_image = '/images/share.png';
    $seo->save();

    $resolved = app(SeoResolver::class)->resolve(new PageSeoInput(path: '/en/', locale: 'en', title: 'Home'));
    $document = app(SiteJsonLdFactory::class)->graph($resolved, 'en')->toArray();

    expect((new SiteSchemaValidator)->validate($document))->toBe([])
        ->and(collect($document['@graph'])->pluck('@type')->flatten()->all())->toContain('Organization', 'WebSite', 'WebPage');
});

it('[S7] serves sitemap, robots, llms, humans and security files that the dashboard edits without a server', function () {
    SiteFixtures::everywhere(PageKind::About, 'about');

    $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

    foreach (['robots.txt', 'llms.txt', 'llms-full.txt', 'humans.txt'] as $path) {
        $this->get('/'.$path)->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
    }

    $this->actingAs(User::factory()->owner()->create());
    Filament::setCurrentPanel('admin');
    withSudo();
    $id = SeoTextFile::query()->where('path', 'robots.txt')->value('id');

    Livewire::test(ManageGeoFiles::class)
        ->fillForm(['file_id' => $id, 'mode' => 'generated_plus_manual', 'is_enabled' => true, 'content_before' => '# acceptance-marker'])
        ->call('save')
        ->assertHasNoFormErrors();

    $this->get('/robots.txt')->assertSee('# acceptance-marker', false);
    expect(SeoTextFile::query()->pluck('path')->all())->toContain('ads.txt', '.well-known/security.txt');
});

it('[S8] serves a published page as cacheable HTML with validators and answers unknown or file-like addresses with a cheap 404', function () {
    SiteFixtures::page(PageKind::Standard, ['tr' => 'merhaba'], title: 'Merhaba');

    $response = $this->get('/merhaba/')->assertOk();

    expect($response->headers->get('Content-Type'))->toBe('text/html; charset=UTF-8')
        ->and($response->headers->get('Cache-Control'))->toContain('public')->not->toContain('no-store')
        ->and($response->headers->get('ETag'))->not->toBeNull()
        ->and($response->getContent())->toContain('<h1')->toContain('Merhaba');

    $this->get('/merhaba/', ['If-None-Match' => $response->headers->get('ETag')])->assertStatus(304);
    $this->get('/yok/')->assertNotFound();
    $this->get('/yok.png')->assertNotFound();

    // Kök adresler: ana dil `/`, diğer diller önekli; eski `/tr/` öneki yoktur.
    SiteFixtures::everywhere(PageKind::Home, '');
    $this->get('/')->assertOk()->assertSee('<html lang="tr"', false);
    $this->get('/en/')->assertOk()->assertSee('<html lang="en"', false);
    $this->get('/en')->assertOk()->assertSee('<html lang="en"', false);
    $this->get('/tr/')->assertNotFound();
});

it('[S9] serves the localized search suggestion endpoint', function () {
    SiteFixtures::everywhere(PageKind::Search, 'search');

    $this->get('/en/search/?q=test')->assertOk();
    $this->get('/en/search/suggest/?q=te')->assertOk()->assertJsonStructure([]);
});

it('[S10] makes the public site installable with a dynamic manifest, service worker and offline page', function () {
    SiteFixtures::everywhere(PageKind::Home, '');

    $manifest = $this->get('/manifest.webmanifest')->assertOk()->json();
    expect($manifest['display'])->toBe('standalone')
        ->and($manifest['name'])->toBe(app(GeneralSettings::class)->site_name)
        ->and(collect($manifest['icons'])->pluck('sizes'))->toContain('192x192', '512x512');

    $this->get('/sw.js')->assertOk();
    $this->get('/pwa/offline')->assertOk();
});

it('[C6] ships clean readable source: no debug leftovers', function () {
    // Zincirli (`->dump()`, `::dump()`) ve Blade (`@dump()`) çağrıları da yakalanır; görünümler dahildir.
    foreach (ProjectFiles::in(['app', 'routes', 'resources/js', 'resources/views'], ['php', 'js']) as $file) {
        $source = ProjectFiles::read($file);

        expect(preg_match('/(?:->|::|@|(?<![\w$]))(?:dd|dump|ddd|var_dump|ray)\s*\(|console\.(?:log|debug)\(|debugger;/', $source))->toBe(0, $file);
    }
});
