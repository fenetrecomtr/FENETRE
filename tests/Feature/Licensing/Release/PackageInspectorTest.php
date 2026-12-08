<?php

use App\Services\Licensing\Release\ReleasePackageInspector;
use Tests\Feature\Licensing\Release\Support\BuildsPackages;

uses(BuildsPackages::class);

beforeEach(function () {
    $this->bootPackages();
    $this->inspector = app(ReleasePackageInspector::class);
});
afterEach(fn () => $this->shutdownPackages());

/** @return list<string> */
function inspectionCodes(object $inspection): array
{
    return array_column($inspection->errors, 'code');
}

it('accepts a clean package and reports its digest, size and version marker', function () {
    $path = $this->buildPackage('1.1.0', ['update-manifest.json' => json_encode(['delete' => ['app/Old.php', 'resources/views/legacy']])]);

    $inspection = $this->inspector->inspect($path, '1.1.0');

    expect($inspection->passed())->toBeTrue()
        ->and($inspection->sha256)->toBe(hash_file('sha256', $path))
        ->and($inspection->size)->toBe(filesize($path))
        ->and($inspection->versionMarker)->toBe('1.1.0')
        ->and($inspection->deletePaths)->toBe(['app/Old.php', 'resources/views/legacy'])
        ->and($inspection->entryCount)->toBe(3);
});

it('rejects a package that is not a zip file', function () {
    $path = $this->packageDirectory.'/fake.zip';
    file_put_contents($path, 'not a zip');

    expect(inspectionCodes($this->inspector->inspect($path, '1.1.0')))->toBe(['not_zip']);
});

it('rejects path traversal, absolute, drive-letter and backslash entries', function (string $entry) {
    $path = $this->buildPackage('1.1.0', [$entry => 'x']);

    expect(inspectionCodes($this->inspector->inspect($path, '1.1.0')))->toContain('unsafe_entry');
})->with(['../escape.php', 'app/../../escape.php', '/etc/cron.d/job', 'C:/Windows/x.php', 'app\\evil.php']);

it('rejects symbolic link entries', function () {
    expect(inspectionCodes($this->inspector->inspect($this->buildSymlinkPackage(), '1.1.0')))->toContain('symlink_entry');
});

it('rejects a suspiciously high compression ratio', function () {
    $path = $this->buildPackage('1.1.0', ['storage-dump.bin' => str_repeat("\0", 4 * 1024 * 1024)]);

    expect(inspectionCodes($this->inspector->inspect($path, '1.1.0')))->toContain('compression_ratio');
});

it('enforces the entry count and unpacked size limits', function () {
    config(['licensing.inspection.max_entries' => 2]);
    $path = $this->buildPackage('1.1.0', ['a.php' => 'a']);

    expect(inspectionCodes($this->inspector->inspect($path, '1.1.0')))->toBe(['too_many_entries']);

    config(['licensing.inspection.max_entries' => 100, 'licensing.inspection.max_unpacked_bytes' => 10]);

    expect(inspectionCodes($this->inspector->inspect($path, '1.1.0')))->toContain('too_large_unpacked');
});

it('rejects a package above the client download size limit', function () {
    config(['licensing.download.max_bytes' => 10]);

    expect(inspectionCodes($this->inspector->inspect($this->buildPackage(), '1.1.0')))->toBe(['file_too_large']);
});

it('rejects an invalid manifest and manifests that delete protected paths', function (array|string $manifest, string $code) {
    $path = $this->buildPackage('1.1.0', ['update-manifest.json' => is_string($manifest) ? $manifest : json_encode($manifest)]);

    expect(inspectionCodes($this->inspector->inspect($path, '1.1.0')))->toContain($code);
})->with([
    'not json' => ['{broken', 'manifest_invalid'],
    'delete is not a list' => [['delete' => 'app'], 'manifest_invalid'],
    'unsafe path' => [['delete' => ['../outside']], 'manifest_invalid'],
    'env file' => [['delete' => ['.env']], 'manifest_protected'],
    'env variant' => [['delete' => ['.env.production']], 'manifest_protected'],
    'auth json' => [['delete' => ['auth.json']], 'manifest_protected'],
    'storage' => [['delete' => ['storage/app']], 'manifest_protected'],
    'bootstrap cache' => [['delete' => ['bootstrap/cache']], 'manifest_protected'],
    'public storage' => [['delete' => ['public/storage']], 'manifest_protected'],
    'parent of public storage' => [['delete' => ['public']], 'manifest_protected'],
    'node modules' => [['delete' => ['node_modules']], 'manifest_protected'],
    'git' => [['delete' => ['.git/config']], 'manifest_protected'],
    'project root' => [['delete' => ['.']], 'manifest_protected'],
]);

it('rejects a package whose embedded version differs from the registered version', function () {
    $path = $this->buildPackage('1.0.9');

    expect(inspectionCodes($this->inspector->inspect($path, '1.1.0')))->toBe(['version_mismatch']);
});

it('accepts a package without an embedded version marker', function () {
    $inspection = $this->inspector->inspect($this->buildPackage('1.1.0', withMarker: false), '1.1.0');

    expect($inspection->passed())->toBeTrue()->and($inspection->versionMarker)->toBeNull();
});
