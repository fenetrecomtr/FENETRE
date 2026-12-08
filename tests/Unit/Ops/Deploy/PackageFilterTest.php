<?php

use App\Services\Ops\Deploy\PackageFilter;

it('excludes development, management and secret paths but keeps application files', function (string $path, bool $excluded) {
    expect((new PackageFilter)->excludes($path))->toBe($excluded);
})->with([
    'AI guide' => ['AGENTS.md', true],
    'nested markdown' => ['vendor/a/b/README.md', true],
    'vendor docs dir' => ['vendor/a/b/docs/x.html', true],
    'license kept' => ['vendor/a/b/LICENSE', false],
    'tests dir' => ['tests/Feature/X.php', true],
    'deploy templates' => ['deploy/nginx/site.conf.example', true],
    'env file' => ['.env', true],
    'env variant' => ['.env.production', true],
    'env example kept' => ['.env.example', false],
    'auth.json' => ['auth.json', true],
    'ds store anywhere' => ['app/Http/.DS_Store', true],
    'assistant dirs' => ['.claude/settings.json', true],
    'storage' => ['storage/logs/app.log', true],
    'pem anywhere' => ['keys/a.pem', true],
    'app source' => ['app/Models/User.php', false],
    'build output' => ['public/build/assets/app.js', false],
    'lang' => ['lang/de/app.php', false],
    'name like tests but not root' => ['app/Support/tests.php', false],
]);

it('lets explicit keep entries win over exclusions', function () {
    $filter = new PackageFilter(['*.md'], ['KEEP.md']);

    expect($filter->excludes('KEEP.md'))->toBeFalse()->and($filter->excludes('OTHER.md'))->toBeTrue();
});
