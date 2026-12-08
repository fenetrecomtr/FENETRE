<?php

use App\Models\Ops\BackupRun;
use App\Services\Ops\Backup\BackupException;
use App\Services\Ops\Backup\BackupService;
use App\Services\Ops\Backup\BackupStatus;
use App\Services\Ops\Backup\BackupType;
use App\Services\Ops\Backup\RestoreTargetGuard;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/BackupHelpers.php';

beforeEach(function () {
    $this->directory = useIsolatedBackupDisk();
});

afterEach(function () {
    removeBackupDisk($this->directory);
});

/**
 * Hedef veritabanında bu tablo var mı? Test işlemi tekrarlanabilir-okuma anlık görüntüsü tuttuğundan, işlem dışında
 * oluşan tabloları görmek için ayrı (işlemsiz) bir bağlantı kullanılır.
 */
function tableExistsIn(string $database, string $table): bool
{
    DB::purge('ops_test_probe');
    DB::connectUsing('ops_test_probe', config('database.connections.'.config('database.default')));

    $exists = DB::connection('ops_test_probe')->selectOne('SELECT COUNT(*) AS total FROM information_schema.tables WHERE table_schema = ? AND table_name = ?', [$database, $table])->total > 0;
    DB::purge('ops_test_probe');

    return $exists;
}

/** Test boyunca oluşan geri yükleme hedefini siler. */
function dropRestoreTarget(): void
{
    DB::connectUsing('ops_test_probe', config('database.connections.'.config('database.default')));
    DB::connection('ops_test_probe')->statement('DROP DATABASE IF EXISTS `'.verifyDatabaseName().'`');
    DB::purge('ops_test_probe');
}

it('takes a database, files or full backup from the command line and rejects bad options', function () {
    $this->artisan('ops:backup --type=database')->assertSuccessful();
    $this->artisan('ops:backup --type=files')->assertSuccessful();
    expect(BackupRun::query()->count())->toBe(2);

    $this->artisan('ops:backup --type=full --trigger=schedule')->assertSuccessful();
    expect(BackupRun::query()->count())->toBe(4);

    $this->artisan('ops:backup --type=nonsense')->assertExitCode(2);
    $this->artisan('ops:backup --trigger=nonsense')->assertExitCode(2);
})->skip(fn () => ! mysqlToolsAvailable(), 'mysqldump/mysql not installed');

it('exits non-zero when the backup fails', function () {
    config(['ops.backup.binaries.mysqldump' => '/nonexistent/mysqldump']);

    $this->artisan('ops:backup --type=database')->assertFailed();

    expect(BackupRun::query()->sole()->status)->toBe(BackupStatus::Failed);
});

it('verifies the latest backup from the command line and rejects an unknown id', function () {
    $run = app(BackupService::class)->run(BackupType::Database);

    $this->artisan('ops:backup:verify')->assertSuccessful();
    expect($run->fresh()->status)->toBe(BackupStatus::Verified);

    $this->artisan('ops:backup:verify 01ARZ3NDEKTSV4RRFFQ69G5FAV')->assertFailed();

    file_put_contents($this->directory.'/'.$run->file_name, 'tampered', FILE_APPEND);
    $this->artisan('ops:backup:verify '.$run->public_id)->assertFailed();
    expect($run->fresh()->status)->toBe(BackupStatus::VerifyFailed);
})->skip(fn () => ! mysqlToolsAvailable(), 'mysqldump/mysql not installed');

it('restores a verified backup into the disposable database, never into the live one', function () {
    $run = app(BackupService::class)->run(BackupType::Database);
    $this->artisan('ops:backup:verify')->assertSuccessful();

    try {
        $this->artisan('ops:restore')->assertSuccessful();

        expect(tableExistsIn(verifyDatabaseName(), 'users'))->toBeTrue()
            ->and(tableExistsIn(verifyDatabaseName(), 'backup_runs'))->toBeTrue();
    } finally {
        dropRestoreTarget();
    }

    expect($run->fresh()->status)->toBe(BackupStatus::Verified);
})->skip(fn () => ! mysqlToolsAvailable(), 'mysqldump/mysql not installed');

it('refuses to restore onto the live database without the explicit flag, or onto a non-disposable name', function () {
    $run = app(BackupService::class)->run(BackupType::Database);
    $live = (string) config('database.connections.mysql.database');

    $this->artisan('ops:restore '.$run->public_id.' --database='.$live)->assertFailed();
    $this->artisan('ops:restore '.$run->public_id.' --database=orders_production')->assertFailed();
    $this->artisan('ops:restore '.$run->public_id.' --database="x; DROP DATABASE y"')->assertFailed();

    expect(DB::table('migrations')->count())->toBeGreaterThan(0)
        ->and(tableExistsIn(verifyDatabaseName(), 'users'))->toBeFalse();
})->skip(fn () => ! mysqlToolsAvailable(), 'mysqldump/mysql not installed');

it('allows the live database as a target only with the overwrite flag at the guard level', function () {
    $guard = app(RestoreTargetGuard::class);
    $live = $guard->liveDatabase();

    expect(fn () => $guard->assertAllowed($live))->toThrow(BackupException::class, 'target_is_live');

    $guard->assertAllowed($live, allowLive: true);
    $guard->assertAllowed(verifyDatabaseName());

    expect(fn () => $guard->assertAllowed('anything_else', allowLive: true))->toThrow(BackupException::class, 'target_not_disposable');
});

it('requires the force flag in production', function () {
    $run = app(BackupService::class)->run(BackupType::Database);
    app()->detectEnvironment(fn () => 'production');

    try {
        $this->artisan('ops:restore '.$run->public_id)->expectsOutputToContain('--force')->assertFailed();
        expect(tableExistsIn(verifyDatabaseName(), 'users'))->toBeFalse();

        $this->artisan('ops:restore '.$run->public_id.' --force')->assertSuccessful();
        expect(tableExistsIn(verifyDatabaseName(), 'users'))->toBeTrue();
    } finally {
        dropRestoreTarget();
    }
})->skip(fn () => ! mysqlToolsAvailable(), 'mysqldump/mysql not installed');

it('refuses to restore a backup whose checksum no longer matches', function () {
    $run = app(BackupService::class)->run(BackupType::Database);
    file_put_contents($this->directory.'/'.$run->file_name, 'tampered', FILE_APPEND);

    $this->artisan('ops:restore '.$run->public_id)->assertFailed();

    expect(tableExistsIn(verifyDatabaseName(), 'users'))->toBeFalse();
})->skip(fn () => ! mysqlToolsAvailable(), 'mysqldump/mysql not installed');

it('refuses disposable-looking targets that belong to another application', function () {
    $guard = app(RestoreTargetGuard::class);

    expect(fn () => $guard->assertAllowed('othererp_testing'))->toThrow(BackupException::class, 'target_not_disposable')
        ->and(fn () => $guard->assertAllowed('othererp_restore_check'))->toThrow(BackupException::class, 'target_not_disposable');

    $guard->assertAllowed(verifyDatabaseName());
});
