<?php

use App\Support\Lang\LangFiles;
use Tests\Feature\Lang\LangFixture;

beforeEach(function () {
    $this->root = LangFixture::make(
        ['tr' => ['demo' => ['hello' => 'Merhaba :name', 'nested' => ['a' => 'A']]], 'en' => ['demo' => ['hello' => 'Hello :name', 'nested' => ['a' => 'A']]]],
        ['config/locales.php' => "<?php\n\nreturn [\n    'supported' => [\n        'tr' => 'Türkçe',\n        'en' => 'English',\n    ],\n    'regions' => [\n        'tr' => 'TR',\n        'en' => 'US',\n    ],\n];\n"],
    );
    config(['locales.source' => 'tr', 'locales.supported' => ['tr' => 'Türkçe', 'en' => 'English']]);
    app()->instance(LangFiles::class, new LangFiles($this->root.'/lang'));
    app()->useConfigPath($this->root.'/config');
});

afterEach(fn () => LangFixture::cleanup($this->root));

it('creates a blank skeleton from the source keys and registers the locale', function () {
    $this->artisan('lang:add', ['code' => 'es', '--name' => 'Español', '--region' => 'es'])->assertExitCode(0);

    $skeleton = require $this->root.'/lang/es/demo.php';

    expect($skeleton)->toBe(['hello' => '', 'nested' => ['a' => '']])
        ->and(file_get_contents($this->root.'/config/locales.php'))->toContain("'es' => 'Español',")
        ->and(file_get_contents($this->root.'/config/locales.php'))->toContain("'es' => 'ES',");
});

it('asks for the region when a name is given without --region', function () {
    $this->artisan('lang:add', ['code' => 'pt', '--name' => 'Português'])
        ->expectsQuestion('Bölge kodu (ISO 3166-1, örn. ES)', 'BR')
        ->assertExitCode(0);

    expect(file_get_contents($this->root.'/config/locales.php'))->toContain("'pt' => 'BR',");
});

it('rejects a malformed region code', function () {
    $this->artisan('lang:add', ['code' => 'es', '--name' => 'Español', '--region' => 'ESP'])->assertExitCode(1);

    expect(is_dir($this->root.'/lang/es'))->toBeFalse();
});

it('keeps the skeleton file loadable and excluded from the fallback chain', function () {
    $this->artisan('lang:add', ['code' => 'es'])->assertExitCode(0);

    expect(is_file($this->root.'/lang/es/demo.php'))->toBeTrue()
        ->and(require $this->root.'/lang/es/demo.php')->toBeArray()
        ->and(file_get_contents($this->root.'/config/locales.php'))->not->toContain("'es'");
});

it('rejects invalid and existing locale codes', function () {
    $this->artisan('lang:add', ['code' => 'english'])->assertExitCode(1);
    $this->artisan('lang:add', ['code' => 'en'])->assertExitCode(1);
    $this->artisan('lang:add', ['code' => 'es', '--name' => "O'Brien"])->assertExitCode(1);
});
