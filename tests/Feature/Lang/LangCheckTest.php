<?php

use App\Support\Lang\KeyUsageScanner;
use App\Support\Lang\LangAudit;
use App\Support\Lang\LangFiles;
use Tests\Feature\Lang\LangFixture;

beforeEach(function () {
    config([
        'locales.source' => 'tr',
        'locales.supported' => ['tr' => 'Türkçe', 'en' => 'English'],
    ]);
});

afterEach(function () {
    if (isset($this->root)) {
        LangFixture::cleanup($this->root);
    }
});

/** @return array<string, list<string>> tür => "dil/grup/anahtar" listesi */
function auditIssues(string $root, bool $scan = false): array
{
    $audit = new LangAudit(new LangFiles($root.'/lang'), new KeyUsageScanner($root));
    $grouped = [];

    foreach ($audit->run($scan) as $issue) {
        $grouped[$issue['type']][] = implode('/', array_filter([$issue['locale'], $issue['group'], $issue['key']]));
    }

    return $grouped;
}

it('passes on consistent language files', function () {
    $this->root = LangFixture::make([
        'tr' => ['demo' => ['hello' => 'Merhaba :name', 'nested' => ['a' => 'A']]],
        'en' => ['demo' => ['hello' => 'Hello :name', 'nested' => ['a' => 'A']]],
    ]);

    expect(auditIssues($this->root))->toBe([]);
});

it('reports missing and extra keys, files, empty values and placeholder mismatches', function () {
    $this->root = LangFixture::make([
        'tr' => [
            'demo' => ['hello' => 'Merhaba :name', 'bye' => 'Hoşça kal', 'blank' => 'Dolu', 'only_tr' => 'x'],
            'other' => ['a' => 'A'],
        ],
        'en' => [
            'demo' => ['hello' => 'Hello', 'bye' => 'Bye :name', 'blank' => '', 'extra' => 'y'],
            'stray' => ['a' => 'A'],
        ],
    ]);

    $issues = auditIssues($this->root);

    expect($issues['missing_key'])->toBe(['en/demo/only_tr'])
        ->and($issues['extra_key'])->toBe(['en/demo/extra'])
        ->and($issues['empty_value'])->toBe(['en/demo/blank'])
        ->and($issues['missing_file'])->toBe(['en/other'])
        ->and($issues['extra_file'])->toBe(['en/stray'])
        ->and($issues['placeholder_mismatch'])->toBe(['en/demo/hello', 'en/demo/bye']);
});

it('reports locale directories that are missing or not registered', function () {
    $this->root = LangFixture::make([
        'tr' => ['demo' => ['a' => 'A']],
        'xx' => ['demo' => ['a' => 'A']],
    ]);

    expect(auditIssues($this->root)['locale_directory'])->toBe(['en', 'xx']);
});

it('finds translation keys used in code that are not defined', function () {
    $this->root = LangFixture::make(
        ['tr' => ['demo' => ['hello' => 'Merhaba', 'group' => ['a' => 'A']]], 'en' => ['demo' => ['hello' => 'Hello', 'group' => ['a' => 'A']]]],
        [
            'app/Example.php' => "<?php\n\$a = __('demo.hello');\n\$b = trans('demo.missing');\n\$c = __('demo.group');\n\$d = __('demo.group.'.\$x);\n\$e = \$this->trans('nope.nope');\n",
            'resources/views/page.blade.php' => "<p>{{ __(\"demo.ghost\") }} @lang('demo.hello')</p>\n",
        ],
    );

    $issues = auditIssues($this->root, scan: true);

    expect($issues['unknown_key'])->toBe(['tr/demo.missing', 'tr/demo.ghost']);
});

it('exits with a failure code and prints JSON for the command', function () {
    $this->root = LangFixture::make([
        'tr' => ['demo' => ['a' => 'A']],
        'en' => ['demo' => ['a' => '']],
    ]);
    app()->instance(LangFiles::class, new LangFiles($this->root.'/lang'));

    $this->artisan('lang:check', ['--json' => true, '--no-scan' => true])
        ->expectsOutputToContain('"empty_value"')
        ->assertExitCode(1);
});

it('exits successfully when everything is consistent', function () {
    $this->root = LangFixture::make([
        'tr' => ['demo' => ['a' => 'A']],
        'en' => ['demo' => ['a' => 'A']],
    ]);
    app()->instance(LangFiles::class, new LangFiles($this->root.'/lang'));

    $this->artisan('lang:check', ['--no-scan' => true])->assertExitCode(0);
});
