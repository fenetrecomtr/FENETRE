<?php

use App\Models\Module;
use App\Models\Plan;
use App\Models\SeoTextFile;
use App\Settings\GeneralSettings;
use App\Settings\SeoSettings;
use App\Support\Seo\SeoEpoch;
use Illuminate\Support\Facades\DB;

it('bumps the epoch when any generated-output input changes', function (Closure $change) {
    $before = SeoEpoch::current();

    $change();

    expect(SeoEpoch::current())->toBeGreaterThan($before);
})->with([
    'plan created' => [fn () => Plan::create(['code' => 'p1', 'name' => ['tr' => 'Plan'], 'is_active' => true])],
    'module created' => [fn () => Module::create(['key' => 'm1', 'name' => ['tr' => 'Modül'], 'is_active' => true])],
    'plan deleted' => [function () {
        $plan = Plan::create(['code' => 'p2', 'name' => ['tr' => 'Plan'], 'is_active' => true]);
        $before = SeoEpoch::current();
        $plan->delete();
        expect(SeoEpoch::current())->toBeGreaterThan($before);
    }],
    'plan price saved' => [function () {
        $plan = Plan::create(['code' => 'p3', 'name' => ['tr' => 'Plan'], 'is_active' => true]);
        $before = SeoEpoch::current();
        $plan->prices()->create(['currency' => 'EUR', 'billing_period' => 'monthly', 'amount' => '10']);
        expect(SeoEpoch::current())->toBeGreaterThan($before);
    }],
    'module price saved' => [function () {
        $module = Module::create(['key' => 'm2', 'name' => ['tr' => 'Modül'], 'is_active' => true]);
        $before = SeoEpoch::current();
        $module->prices()->create(['currency' => 'EUR', 'billing_period' => 'monthly', 'amount' => '10']);
        expect(SeoEpoch::current())->toBeGreaterThan($before);
    }],
    'text file saved' => [fn () => SeoTextFile::where('path', 'humans.txt')->first()->update(['content_before' => 'x'])],
    'seo settings saved' => [function () {
        $settings = app(SeoSettings::class);
        $settings->price_range = '$$';
        $settings->save();
    }],
    'general settings saved' => [function () {
        $settings = app(GeneralSettings::class);
        $settings->site_name = 'Başka Ad';
        $settings->save();
    }],
]);

it('reflects a price change in llms-full.txt immediately', function () {
    $plan = Plan::create(['code' => 'basic', 'name' => ['tr' => 'Temel'], 'is_active' => true]);
    $price = $plan->prices()->create(['currency' => 'EUR', 'billing_period' => 'monthly', 'amount' => '10']);

    $first = $this->get('/llms-full.txt')->getContent();

    $price->update(['amount' => '99']);

    $second = $this->get('/llms-full.txt')->getContent();

    expect($first)->toContain('10')->and($second)->not->toBe($first)->and($second)->toContain('99');
});

it('does not hit the database for the generated body once cached', function () {
    $this->get('/robots.txt')->assertOk();

    DB::enableQueryLog();
    $this->get('/robots.txt')->assertOk();

    // Yalnızca dosya kaydı sorgulanır; ayar, katalog ve parmak izi sorguları yoktur.
    expect(DB::getQueryLog())->toHaveCount(1);
});

it('rejects unknown and wrongly cased paths without touching the generated-output inputs', function () {
    $this->get('/unknown.txt')->assertNotFound();

    DB::enableQueryLog();
    $this->get('/unknown.txt')->assertNotFound();
    $this->get('/ROBOTS.TXT')->assertNotFound();

    // 404 sayfasını site kabuğu çizer (ayar/menü/sayfa okur); metin dosyası girdileri (plan, modül, SEO dosyası) okunmaz.
    $touched = collect(DB::getQueryLog())->pluck('query')->filter(fn (string $sql): bool => preg_match('/from `(plans|modules|seo_text_files|plan_prices)`/', $sql) === 1);

    expect($touched)->toHaveCount(0);
});

it('throttles the unauthenticated text file endpoints', function () {
    $middleware = app('router')->getRoutes()->getByName('seo.text-file')->gatherMiddleware();

    expect(collect($middleware)->contains(fn ($name) => is_string($name) && str_starts_with($name, 'throttle:')))->toBeTrue();
});

it('does not answer 304 to If-Modified-Since after the inputs changed', function () {
    $lastModified = $this->get('/llms-full.txt')->headers->get('Last-Modified');

    $this->get('/llms-full.txt', ['If-Modified-Since' => $lastModified])->assertStatus(304);

    $this->travel(5)->seconds();
    Plan::create(['code' => 'later', 'name' => ['tr' => 'Sonradan'], 'is_active' => true]);

    $this->get('/llms-full.txt', ['If-Modified-Since' => $lastModified])
        ->assertOk()
        ->assertSee('Sonradan');
});

it('keeps Last-Modified stable while nothing changes', function () {
    $first = $this->get('/robots.txt')->headers->get('Last-Modified');
    $this->travel(30)->seconds();

    expect($this->get('/robots.txt')->headers->get('Last-Modified'))->toBe($first);
});
