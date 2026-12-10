<?php

use App\Support\Lang\OverrideAwareLoader;
use App\Support\Lang\OverrideStore;
use Illuminate\Database\QueryException;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Cache;
use Illuminate\Translation\FileLoader;
use Illuminate\Translation\Translator;
use Tests\Feature\Lang\LangFixture;

afterEach(function () {
    if (isset($this->root)) {
        LangFixture::cleanup($this->root);
    }
});

/** Fixture dil klasörü üzerinde, uygulamanın yükleyicisiyle aynı sarmalayıcıyı kullanan çevirici. */
function fixtureTranslator(string $root, string $locale): Translator
{
    $translator = new Translator(new OverrideAwareLoader(new FileLoader(new Filesystem, $root.'/lang'), app(OverrideStore::class)), $locale);
    $translator->setFallback(config('locales.fallback'));

    return $translator;
}

it('wraps the framework translation loader', function () {
    expect(app('translation.loader'))->toBeInstanceOf(OverrideAwareLoader::class);
});

it('prefers panel overrides over file values', function () {
    $this->root = LangFixture::make([
        'tr' => ['demo' => ['hello' => 'Merhaba', 'nested' => ['a' => 'A']]],
        'en' => ['demo' => ['hello' => 'Hello', 'nested' => ['a' => 'A']]],
    ]);

    app(OverrideStore::class)->put('en', 'demo', 'hello', 'Hi there');
    app(OverrideStore::class)->put('en', 'demo', 'nested.a', 'Nested');

    $translator = fixtureTranslator($this->root, 'en');

    expect($translator->get('demo.hello'))->toBe('Hi there')
        ->and($translator->get('demo.nested.a'))->toBe('Nested');

    app(OverrideStore::class)->forget('en', 'demo', 'hello');

    expect(fixtureTranslator($this->root, 'en')->get('demo.hello'))->toBe('Hello');
});

it('falls back to the fallback locale for missing and blank translations', function () {
    config(['locales.fallback' => 'tr']);
    $this->root = LangFixture::make([
        'tr' => ['demo' => ['hello' => 'Merhaba', 'bye' => 'Hoşça kal', 'only_tr' => 'Sadece']],
        'en' => ['demo' => ['hello' => '', 'bye' => 'Bye']],
    ]);

    $translator = fixtureTranslator($this->root, 'en');

    expect($translator->get('demo.hello'))->toBe('Merhaba')
        ->and($translator->get('demo.bye'))->toBe('Bye')
        ->and($translator->get('demo.only_tr'))->toBe('Sadece')
        ->and(fixtureTranslator($this->root, 'de')->get('demo.bye'))->toBe('Hoşça kal');
});

it('uses the configured fallback locale in the application', function () {
    expect(app()->getFallbackLocale())->toBe(config('locales.fallback'));
});

it('applies a saved override to the running application and invalidates the cache', function () {
    $original = __('settings.general.title', [], 'en');

    app(OverrideStore::class)->put('en', 'settings', 'general.title', 'Site Preferences');

    expect(__('settings.general.title', [], 'en'))->toBe('Site Preferences');

    app(OverrideStore::class)->forget('en', 'settings', 'general.title');

    expect(__('settings.general.title', [], 'en'))->toBe($original);
});

it('survives a missing overrides table', function () {
    Cache::shouldReceive('memo')->once()->andReturnSelf();
    Cache::shouldReceive('rememberForever')->once()->andThrow(new QueryException('mysql', 'select * from translation_overrides', [], new Exception('Table missing')));

    expect(app(OverrideStore::class)->all())->toBe([]);
});
