<?php

use App\Models\Ops\BackupRun;
use App\Services\Ops\Backup\BackupException;
use App\Services\Ops\Backup\BackupService;
use App\Services\Ops\Backup\BackupStatus;
use App\Services\Ops\Backup\BackupTrigger;
use App\Services\Ops\Backup\BackupType;
use App\Services\Ops\Backup\RestoreVerifier;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/BackupHelpers.php';

beforeEach(function () {
    $this->directory = useIsolatedBackupDisk();
});

afterEach(function () {
    removeBackupDisk($this->directory);
});

/** Doğrulama veritabanı şu an var mı? (Doğrulama sonrası temizlendiğini sınamak için.) */
function verifyDatabaseExists(): bool
{
    DB::purge('ops_test_probe');
    DB::connectUsing('ops_test_probe', config('database.connections.'.config('database.default')));

    $exists = DB::connection('ops_test_probe')->selectOne('SELECT COUNT(*) AS total FROM information_schema.schemata WHERE schema_name = ?', [verifyDatabaseName()])->total > 0;
    DB::purge('ops_test_probe');

    return $exists;
}

it('backs up, restores into a separate empty database and verifies counts, then cleans up', function () {
    $run = app(BackupService::class)->run(BackupType::Database);

    $verified = app(RestoreVerifier::class)->verify($run);

    expect($verified->status)->toBe(BackupStatus::Verified)
        ->and($verified->verified_at)->not->toBeNull()
        ->and($verified->error_message)->toBeNull()
        ->and($verified->verify_summary['checks'])->toBe(['checksum' => true, 'restore' => true, 'tables' => true, 'migrations' => true, 'rows' => true])
        ->and($verified->verify_summary['tables_restored'])->toBe($verified->tables_count)
        ->and(verifyDatabaseExists())->toBeFalse();
})->skip(fn () => ! mysqlToolsAvailable(), 'mysqldump/mysql not installed');

it('verifies an encrypted backup', function () {
    config(['ops.backup.encryption_key' => backupEncryptionKey()]);

    $run = app(BackupService::class)->run(BackupType::Database);

    expect($run->is_encrypted)->toBeTrue()
        ->and(app(RestoreVerifier::class)->verify($run)->status)->toBe(BackupStatus::Verified)
        ->and(glob($this->directory.'/.tmp/*'))->toBe([]);
})->skip(fn () => ! mysqlToolsAvailable(), 'mysqldump/mysql not installed');

it('rejects a corrupted backup file on checksum before restoring anything', function () {
    $run = app(BackupService::class)->run(BackupType::Database);
    file_put_contents($this->directory.'/'.$run->file_name, 'tampered', FILE_APPEND);

    $verified = app(RestoreVerifier::class)->verify($run);

    expect($verified->status)->toBe(BackupStatus::VerifyFailed)
        ->and($verified->error_message)->toBe('checksum_mismatch')
        ->and($verified->verify_summary['checks'])->toBe(['checksum' => false])
        ->and($verified->verified_at)->toBeNull()
        ->and(verifyDatabaseExists())->toBeFalse();
})->skip(fn () => ! mysqlToolsAvailable(), 'mysqldump/mysql not installed');

it('rejects a file whose manifest checksum was altered', function () {
    $run = app(BackupService::class)->run(BackupType::Database);
    $manifestPath = $this->directory.'/'.$run->file_name.'.manifest.json';
    $manifest = json_decode((string) file_get_contents($manifestPath), true);
    $manifest['sha256'] = str_repeat('0', 64);
    file_put_contents($manifestPath, json_encode($manifest));

    expect(app(RestoreVerifier::class)->verify($run)->error_message)->toBe('checksum_mismatch');
})->skip(fn () => ! mysqlToolsAvailable(), 'mysqldump/mysql not installed');

it('fails verification when a restored table count falls outside the recorded range', function () {
    $run = app(BackupService::class)->run(BackupType::Database);
    $manifestPath = $this->directory.'/'.$run->file_name.'.manifest.json';
    $manifest = json_decode((string) file_get_contents($manifestPath), true);
    $manifest['tables']['migrations'] = ['min' => 99999, 'max' => 99999];
    file_put_contents($manifestPath, json_encode($manifest));

    $verified = app(RestoreVerifier::class)->verify($run);

    expect($verified->status)->toBe(BackupStatus::VerifyFailed)
        ->and($verified->error_message)->toBe('row_count_mismatch')
        ->and($verified->verify_summary['mismatches'][0])->toStartWith('rows:migrations:')
        ->and(verifyDatabaseExists())->toBeFalse();
})->skip(fn () => ! mysqlToolsAvailable(), 'mysqldump/mysql not installed');

it('refuses to verify into the live database or into a name that is not disposable', function (string $target, string $reason) {
    $run = app(BackupService::class)->run(BackupType::Database);
    config(['ops.backup.verify_database' => $target === 'live' ? config('database.connections.mysql.database') : $target]);

    $verified = app(RestoreVerifier::class)->verify($run);

    expect($verified->status)->toBe(BackupStatus::VerifyFailed)
        ->and($verified->error_message)->toBe($reason);
})->with([
    'live database' => ['live', 'target_is_live'],
    'production-looking name' => ['some_production_data', 'target_not_disposable'],
    'invalid identifier' => ['bad name; DROP DATABASE x', 'target_invalid'],
])->skip(fn () => ! mysqlToolsAvailable(), 'mysqldump/mysql not installed');

it('does not touch the live database while verifying', function () {
    $run = app(BackupService::class)->run(BackupType::Database);

    // İşaret kaydı dökümden SONRA eklenir: doğrulayıcı yedeği canlı veritabanına yüklerse bu satır kaybolur.
    $marker = BackupRun::query()->create([
        'type' => BackupType::Files, 'trigger' => BackupTrigger::Manual, 'status' => BackupStatus::Failed, 'started_at' => now(),
    ]);

    app(RestoreVerifier::class)->verify($run);

    expect(BackupRun::query()->whereKey($marker->id)->exists())->toBeTrue()
        ->and(BackupRun::query()->count())->toBe(2);
})->skip(fn () => ! mysqlToolsAvailable(), 'mysqldump/mysql not installed');

it('verifies a files archive by listing it', function () {
    $run = app(BackupService::class)->run(BackupType::Files);

    $verified = app(RestoreVerifier::class)->verify($run);

    expect($verified->status)->toBe(BackupStatus::Verified)->and($verified->verify_summary['checks'])->toBe(['checksum' => true, 'archive' => true]);
});

it('marks a run without a file as failed verification', function () {
    $run = app(BackupService::class)->run(BackupType::Database);
    unlink($this->directory.'/'.$run->file_name);

    expect(app(RestoreVerifier::class)->verify($run)->error_message)->toBe('file_missing');
})->skip(fn () => ! mysqlToolsAvailable(), 'mysqldump/mysql not installed');

it('refuses a second concurrent verification and leaves the record untouched', function () {
    $run = BackupRun::query()->create([
        'type' => BackupType::Database, 'trigger' => BackupTrigger::Schedule, 'status' => BackupStatus::Succeeded,
        'file_name' => 'db-20261203-021000.sql.gz', 'sha256' => str_repeat('a', 64), 'started_at' => now(),
    ]);
    $lock = Cache::lock('ops-backup-verify', 60);
    $lock->get();

    expect(fn () => app(RestoreVerifier::class)->verify($run))->toThrow(BackupException::class)
        ->and($run->fresh()->status)->toBe(BackupStatus::Succeeded);

    $lock->release();
});
