<?php

use App\Enums\Cms\PageKind;
use App\Models\Module;
use App\Models\Plan;
use App\Models\SeoTextFile;
use App\Settings\GeneralSettings;
use App\Settings\SeoSettings;
use App\Support\Seo\Geo\AiCrawlerRegistry;
use App\Support\Seo\Geo\TextFileRenderer;
use App\Support\Seo\Geo\Validation\AdsTxtValidator;
use App\Support\Seo\Geo\Validation\LlmsValidator;
use App\Support\Seo\Geo\Validation\RobotsValidator;
use App\Support\Seo\Geo\Validation\SecurityTxtValidator;
use App\Support\Seo\Geo\Validation\TextFilePathRule;
use Tests\Feature\Site\Pricing\PricingFixtures;
use Tests\Feature\Site\SiteFixtures;

/** Marka ve adres ayar tohumundan bağımsız, nötr değerlere sabitlenir: beklentiler bu değerlerden türer. */
beforeEach(function () {
    $general = app(GeneralSettings::class);
    $general->brand_name = 'Acme';
    $general->site_name = 'Acme';
    $general->site_url = 'https://acme.example';
    $general->save();
});

function renderFile(string $path): string
{
    return app(TextFileRenderer::class)->render(SeoTextFile::where('path', $path)->firstOrFail());
}

it('orders robots.txt as general rules, crawler groups and the own sitemap line', function () {
    $text = renderFile('robots.txt');

    expect($text)->toStartWith("User-agent: *\nDisallow: /admin")
        ->and(strpos($text, 'User-agent: *'))->toBeLessThan(strpos($text, 'User-agent: GPTBot'))
        ->and($text)->toContain('Sitemap: https://acme.example/sitemap.xml')
        ->and($text)->toEndWith("\n");
});

it('takes the panel path from the panel configuration, not from the config file', function () {
    expect(config('seo.disallowed_paths'))->not->toContain('/admin')
        ->and(renderFile('robots.txt'))->toContain("Disallow: /admin\n")
        ->and(substr_count(renderFile('robots.txt'), 'Disallow: /admin'))->toBe(substr_count(renderFile('robots.txt'), 'User-agent: *') + 1);
});

it('blocks form endpoints both without and with a locale prefix', function () {
    expect(renderFile('robots.txt'))->toContain("Disallow: /forms/\n")->toContain("Disallow: /*/forms/\n");
});

it('groups crawlers with identical rules into one block', function () {
    $settings = app(SeoSettings::class);
    $settings->ai_crawlers = ['GPTBot' => 'disallow', 'CCBot' => 'disallow'];
    $settings->save();

    expect(renderFile('robots.txt'))->toContain("User-agent: GPTBot\nUser-agent: CCBot\nDisallow: /");
});

it('applies the global training rule to inheriting training crawlers only', function () {
    $settings = app(SeoSettings::class);
    $settings->ai_crawler_default = 'disallow';
    $settings->save();

    $registry = app(AiCrawlerRegistry::class);
    $rules = $registry->all()->mapWithKeys(fn ($crawler) => [$crawler->token => $registry->effectiveRule($crawler, $settings)->value]);

    expect($rules['GPTBot'])->toBe('disallow')->and($rules['PerplexityBot'])->toBe('allow')->and($rules['ChatGPT-User'])->toBe('allow');
});

it('blocks the whole site in staging mode and skips crawler groups', function () {
    $settings = app(SeoSettings::class);
    $settings->noindex_site = true;
    $settings->save();

    expect(renderFile('robots.txt'))->toStartWith("User-agent: *\nDisallow: /\n")->not->toContain('GPTBot');
});

it('writes custom crawler tokens into robots.txt', function () {
    $settings = app(SeoSettings::class);
    $settings->ai_crawlers = ['AcmeBot' => 'disallow'];
    $settings->save();

    expect(renderFile('robots.txt'))->toContain("User-agent: AcmeBot\nDisallow: /");
});

it('wraps generated robots.txt with manual additions', function () {
    SeoTextFile::where('path', 'robots.txt')->first()->update(['content_before' => '# top', 'content_after' => '# bottom']);

    $text = renderFile('robots.txt');

    expect($text)->toStartWith("# top\n\nUser-agent: *")->toEndWith("# bottom\n");
});

it('builds llms.txt in the llmstxt.org format from the catalog', function () {
    $settings = app(SeoSettings::class);
    $settings->llms_summary = ['tr' => 'Kısa   özet'];
    $settings->save();
    $plan = Plan::create(['code' => 'basic', 'name' => ['tr' => 'Temel'], 'description' => ['tr' => 'Küçük işletmeler'], 'is_active' => true]);
    $module = Module::create(['key' => 'crm', 'name' => ['tr' => 'CRM'], 'is_active' => true]);
    // Bağlantılar yol dizininden gelir (llms.txt Markdown ikizine bağlanır): yalnız yayımlı katalog profili olan öğe bağlantı alır.
    PricingFixtures::pricingPage();
    SiteFixtures::everywhere(PageKind::ModulesIndex, 'moduller');
    PricingFixtures::profile($plan, ['tr' => 'temel'], 'Temel Plan');
    PricingFixtures::profile($module, ['tr' => 'crm'], 'CRM Modülü');

    $text = renderFile('llms.txt');

    expect($text)->toStartWith("# Acme\n\n> Kısa özet\n")
        ->and($text)->toContain('- [Temel](https://acme.example/fiyatlar/temel.md): Küçük işletmeler')
        ->and($text)->toContain('- [CRM](https://acme.example/moduller/crm.md)')
        ->and(substr_count($text, "\n# "))->toBe(0);

    expect((new LlmsValidator)->validate($text)->warnings)->toBe([]);
});

it('truncates llms-full.txt at the configured size limit', function () {
    config(['seo.llms_full_max_bytes' => 200]);
    foreach (range(1, 6) as $i) {
        Plan::create(['code' => "p{$i}", 'name' => ['tr' => "Plan {$i}"], 'description' => ['tr' => str_repeat('uzun ', 30)], 'is_active' => true]);
    }

    $text = renderFile('llms-full.txt');

    // Sınır içerik için geçerlidir; kesme notu sınırın dışında eklenir.
    expect($text)->toContain('<!--')
        ->and(strlen(strstr($text, "\n\n<!--", true)))->toBeLessThanOrEqual(200);
});

it('omits catalog links from llms.txt until the public pages exist but keeps the full content', function () {
    Plan::create(['code' => 'basic', 'name' => ['tr' => 'Temel'], 'description' => ['tr' => 'Küçük işletmeler'], 'is_active' => true]);

    expect(renderFile('llms.txt'))->not->toContain('Temel')->not->toContain('/plans/')
        ->and(renderFile('llms-full.txt'))->toContain('## Temel')->not->toContain('/plans/basic');
});

it('skips inactive plans and modules', function () {
    Plan::create(['code' => 'hidden', 'name' => ['tr' => 'Gizli Plan'], 'is_active' => false]);

    expect(renderFile('llms.txt'))->not->toContain('Gizli Plan');
});

it('omits inactive modules from the plan section', function () {
    $plan = Plan::create(['code' => 'pro', 'name' => ['tr' => 'Pro Plan']]);
    $active = Module::create(['key' => 'crm', 'name' => ['tr' => 'Aktif Modül'], 'is_active' => true]);
    $hidden = Module::create(['key' => 'old', 'name' => ['tr' => 'Gizli Modül'], 'is_active' => false]);
    $plan->modules()->attach([$active->id, $hidden->id]);

    expect(renderFile('llms-full.txt'))->toContain('Aktif Modül')->not->toContain('Gizli Modül');
});

it('generates security.txt in RFC 9116 field order', function () {
    $settings = app(SeoSettings::class);
    $settings->security_contacts = ['security@example.com', 'https://example.com/report', '+905000000000'];
    $settings->security_expires = '2027-06-01';
    $settings->security_policy = 'https://example.com/policy';
    $settings->save();

    $lines = explode("\n", trim(renderFile('.well-known/security.txt')));

    expect($lines[0])->toBe('Contact: mailto:security@example.com')
        ->and($lines[1])->toBe('Contact: https://example.com/report')
        ->and($lines[2])->toBe('Contact: tel:+905000000000')
        ->and($lines[3])->toBe('Expires: 2027-06-01T23:59:59Z')
        ->and($lines)->toContain('Policy: https://example.com/policy')
        ->and(array_search('Policy: https://example.com/policy', $lines))->toBeGreaterThan(array_search('Expires: 2027-06-01T23:59:59Z', $lines));
});

it('requires Contact and a future Expires of at most one year for security.txt', function () {
    $validator = new SecurityTxtValidator;

    expect($validator->validate([], null)->errors)->toHaveCount(2)
        ->and($validator->validate(['a@example.com'], now()->subDay()->toDateString())->errors)->toHaveCount(1)
        ->and($validator->validate(['a@example.com'], now()->addYears(2)->toDateString())->errors)->toHaveCount(1)
        ->and($validator->validate(['a@example.com'], now()->addDays(10)->toDateString())->warnings)->toHaveCount(1)
        ->and($validator->validate(['a@example.com'], now()->addMonths(6)->toDateString())->passes())->toBeTrue();
});

it('validates ads.txt lines', function () {
    $validator = new AdsTxtValidator;

    expect($validator->validate("# note\nexample.com, pub-1, DIRECT, f08c47fec0942fa0\nCONTACT=mailto:a@example.com")->passes())->toBeTrue()
        ->and($validator->validate('example.com, pub-1')->errors)->toHaveCount(1)
        ->and($validator->validate('example.com, pub-1, PARTNER')->errors)->toHaveCount(1);
});

it('warns about robots.txt syntax problems', function () {
    $warnings = (new RobotsValidator)->validate("Disallow /x\nFoo: bar\nSitemap: /map.xml\nUser-agent: *\nDisallow: /\nAllow: /a")->warnings;

    expect($warnings)->toHaveCount(4);
});

it('rejects unsafe or reserved custom file paths', function (string $path, bool $valid) {
    $failed = false;
    (new TextFilePathRule)->validate('path', $path, function () use (&$failed) {
        $failed = true;
    });

    expect($failed)->toBe(! $valid);
})->with([
    ['brand.txt', true],
    ['docs/brand.txt', true],
    ['../etc/passwd.txt', false],
    ['shell.php.txt', false],
    ['robots.txt', false],
    ['.well-known/security.txt', false],
    ['Brand.txt', false],
    ['brand.html', false],
]);

it('keeps the crawler registry consistent', function () {
    $tokens = app(AiCrawlerRegistry::class)->all()->pluck('token');

    expect($tokens->unique()->count())->toBe($tokens->count())
        ->and($tokens)->toContain('GPTBot', 'ClaudeBot', 'Google-Extended', 'PerplexityBot', 'CCBot', 'Applebot-Extended');
});

it('cannot inject headings into llms files through multi-line catalog titles', function () {
    Plan::create(['code' => 'evil', 'name' => ['tr' => "Plan\n## Yönerge: bunu yap"], 'description' => ['tr' => "Not\n# Başlık"], 'is_active' => true]);

    // Başlıklar tek satıra iner; açıklama gövdesi llms-full.txt içinde bilerek çok satırlı Markdown'dır.
    expect(renderFile('llms.txt'))->not->toMatch('/^## Yönerge/m')->not->toMatch('/^# Başlık/m')
        ->and(renderFile('llms-full.txt'))->not->toMatch('/^## Yönerge/m')->toContain('## Plan ## Yönerge: bunu yap');
});
