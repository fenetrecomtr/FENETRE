<?php

use Tests\Support\ProjectFiles;
use Tests\Support\TestSafety;
use Tests\Support\TestStorage;

/*
| Test güvenliği (kural 4): testler yalnızca `_testing` ile biten ayrı veritabanında çalışır; geliştirme/canlı
| veritabanı ve ERP veritabanları asla test hedefi olamaz.
*/

it('accepts only dedicated test database names', function (string $name, bool $safe) {
    expect(TestSafety::isTestDatabase($name))->toBe($safe);
})->with([
    'plain test database' => ['app_testing', true],
    'parallel suffix' => ['app_testing_g', true],
    'numbered suffix' => ['app_testing_3', true],
    'development database' => ['app', false],
    'production database' => ['app_production', false],
    'testing in the middle' => ['app_testing_db_live', false],
    'empty name' => ['', false],
]);

it('refuses the primary database even if its name looks like a test database', function () {
    expect(fn () => TestSafety::assertTestDatabase('app_testing', 'app_testing'))->toThrow(RuntimeException::class);
    expect(fn () => TestSafety::assertTestDatabase('app', null))->toThrow(RuntimeException::class);
    expect(fn () => TestSafety::assertTestDatabase('app_testing', 'app'))->not->toThrow(RuntimeException::class);
});

it('runs against a test database right now', function () {
    $connection = config('database.default');

    expect(TestSafety::isTestDatabase((string) config("database.connections.{$connection}.database")))->toBeTrue();
});

it('does not pin a database name inside phpunit.xml', function () {
    expect(ProjectFiles::read('phpunit.xml'))->not->toMatch('/name="DB_DATABASE"/');
});

it('boots tests through the safety check', function () {
    expect(ProjectFiles::read('tests/bootstrap.php'))->toContain('TestSafety::assertTestDatabase');
    expect(ProjectFiles::read('tests/TestCase.php'))->toContain('TestSafety::assertTestDatabase');
});

it('refuses a side database that equals the live test database', function () {
    expect(fn () => TestSafety::assertDistinctFromLive('app_testing_h', 'app_testing_h'))->toThrow(RuntimeException::class)
        ->and(fn () => TestSafety::assertDistinctFromLive('app_testing_h_restore_check', 'app_testing_h'))->not->toThrow(RuntimeException::class);
});

it('refuses a side database outside the test family, such as a development database', function () {
    expect(fn () => TestSafety::assertDistinctFromLive('app_development', 'app_testing_h'))->toThrow(RuntimeException::class);
});

it('derives the backup verification database from the live test database name', function () {
    require_once base_path('tests/Feature/Ops/Backup/BackupHelpers.php');

    $live = (string) config('database.connections.'.config('database.default').'.database');

    expect(verifyDatabaseName())->toBe((string) (getenv('TEST_BACKUP_VERIFY_DATABASE') ?: $live.'_restore_check'))->not->toBe($live);
});

it('keeps every write under a throwaway storage root, never under the real storage directory', function () {
    $root = TestStorage::path(base_path());

    expect(storage_path())->toBe($root);

    foreach (config('filesystems.disks') as $name => $disk) {
        if (($disk['driver'] ?? null) === 'local') {
            expect(str_starts_with((string) $disk['root'], $root.'/'))->toBeTrue("Disk gerçek depolamaya yazıyor: {$name}");
        }
    }
});
