<?php

use App\Models\Ops\BackupRun;
use App\Models\User;
use App\Services\Ops\Backup\BackupCipher;
use App\Services\Ops\Backup\BackupException;
use App\Services\Ops\Backup\BackupService;
use App\Services\Ops\Backup\BackupStatus;
use App\Services\Ops\Backup\BackupTrigger;
use App\Services\Ops\Backup\BackupType;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

require_once __DIR__.'/BackupHelpers.php';

beforeEach(function () {
    $this->directory = useIsolatedBackupDisk();
});

afterEach(function () {
    removeBackupDisk($this->directory);
});

it('builds the mysqldump command as an argument array without the password', function () {
    Process::fake(['*' => Process::describe()->output("-- dump\n")->exitCode(0)]);

    // Sahte süreç çıktı akıtmadığı için yedek boş döküm nedeniyle başarısız sayılır; burada yalnız komut biçimi sınanır.
    app(BackupService::class)->run(BackupType::Database);

    Process::assertRan(function ($process) {
        $command = $process->command;

        return is_array($command)
            && $command[0] === 'mysqldump'
            && in_array('--single-transaction', $command, true)
            && in_array('--routines', $command, true)
            && in_array('--triggers', $command, true)
            && collect($command)->contains(fn ($part) => str_starts_with($part, '--defaults-extra-file='))
            && ! collect($command)->contains(fn ($part) => str_contains($part, (string) config('database.connections.mysql.password')) && config('database.connections.mysql.password') !== '')
            && ! collect($command)->contains(fn ($part) => str_starts_with($part, '--password'));
    });
});

it('writes a gzip dump with a matching sha256, a manifest and private permissions', function () {
    $this->actingAs($user = User::factory()->owner()->create());

    $run = app(BackupService::class)->run(BackupType::Database, BackupTrigger::Manual, $user);

    $path = $this->directory.'/'.$run->file_name;

    expect($run->status)->toBe(BackupStatus::Succeeded)
        ->and($run->file_name)->toMatch('/^db-\d{8}-\d{6}\.sql\.gz$/')
        ->and($run->created_by)->toBe($user->id)
        ->and($run->sha256)->toBe(hash_file('sha256', $path))
        ->and($run->size_bytes)->toBe(filesize($path))
        ->and($run->tables_count)->toBeGreaterThan(10)
        ->and($run->is_encrypted)->toBeFalse()
        ->and(decoct(fileperms($this->directory) & 0777))->toBe('700')
        ->and(decoct(fileperms($path) & 0777))->toBe('600')
        ->and(glob($this->directory.'/*.partial'))->toBe([])
        ->and(gzdecode((string) file_get_contents($path)))->toContain('CREATE TABLE `backup_runs`');

    $manifest = json_decode((string) file_get_contents($path.'.manifest.json'), true);

    expect($manifest['sha256'])->toBe($run->sha256)
        ->and($manifest['tables'])->toHaveKey('users')
        ->and($manifest['tables']['users']['min'])->toBeLessThanOrEqual($manifest['tables']['users']['max']);
})->skip(fn () => ! mysqlToolsAvailable(), 'mysqldump/mysql not installed');

it('never records the database name or any path in the run row', function () {
    $run = app(BackupService::class)->run(BackupType::Database);

    $row = json_encode($run->fresh()->getAttributes());

    expect($row)->not->toContain((string) config('database.connections.mysql.database'))
        ->and($row)->not->toContain($this->directory)
        ->and($run->database_name_hash)->toHaveLength(64);
})->skip(fn () => ! mysqlToolsAvailable(), 'mysqldump/mysql not installed');

it('fails cleanly: partial file removed, no final file, run marked failed with a code', function () {
    Process::fake(['*' => Process::result(output: '', errorOutput: 'boom', exitCode: 2)]);

    $run = app(BackupService::class)->run(BackupType::Database);

    expect($run->status)->toBe(BackupStatus::Failed)
        ->and($run->error_message)->toBe('dump_failed')
        ->and($run->file_name)->toBeNull()
        ->and(File::files($this->directory))->toBe([]);
});

it('encrypts the dump with the configured key and refuses a wrong key or a truncated file', function () {
    config(['ops.backup.encryption_key' => $key = backupEncryptionKey()]);

    $run = app(BackupService::class)->run(BackupType::Database);
    $path = $this->directory.'/'.$run->file_name;

    expect($run->is_encrypted)->toBeTrue()
        ->and($run->file_name)->toEndWith('.sql.gz.enc')
        ->and(app(BackupCipher::class)->isEncrypted($path))->toBeTrue()
        ->and($run->sha256)->toBe(hash_file('sha256', $path));

    $raw = base64_decode(substr($key, 7));
    $plain = $this->directory.'/plain.sql.gz';
    app(BackupCipher::class)->decrypt($path, $plain, $raw);

    expect(gzdecode((string) file_get_contents($plain)))->toContain('CREATE TABLE');

    expect(fn () => app(BackupCipher::class)->decrypt($path, $plain, random_bytes(32)))->toThrow(BackupException::class);

    $truncated = $this->directory.'/truncated.enc';
    file_put_contents($truncated, substr((string) file_get_contents($path), 0, (int) (filesize($path) / 2)));

    expect(fn () => app(BackupCipher::class)->decrypt($truncated, $plain, $raw))->toThrow(BackupException::class);
})->skip(fn () => ! mysqlToolsAvailable(), 'mysqldump/mysql not installed');

it('refuses an encrypted file whose chunk length field is out of bounds without allocating memory', function () {
    is_dir($this->directory) || mkdir($this->directory, 0700, true);
    $key = random_bytes(SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES);
    $source = $this->directory.'/plain.bin';
    $encrypted = $this->directory.'/plain.bin.enc';
    file_put_contents($source, 'backup payload');
    app(BackupCipher::class)->encrypt($source, $encrypted, $key);

    // Uzunluk alanı (4 bayt, magic + 24 bayt başlıktan sonra) 4 GB'ı gösterecek biçimde bozulur.
    $corrupt = $this->directory.'/corrupt.enc';
    file_put_contents($corrupt, substr((string) file_get_contents($encrypted), 0, 28)."\xFF\xFF\xFF\xFF");

    expect(fn () => app(BackupCipher::class)->decrypt($corrupt, $this->directory.'/out.bin', $key))->toThrow(BackupException::class);
});

it('rejects an invalid encryption key', function () {
    config(['ops.backup.encryption_key' => 'base64:'.base64_encode('too-short')]);

    $run = app(BackupService::class)->run(BackupType::Database);

    expect($run->status)->toBe(BackupStatus::Failed)->and($run->error_message)->toBe('encryption_key_invalid');
});

it('allows only one backup at a time', function () {
    $lock = Cache::lock('ops-backup', 60);
    expect($lock->get())->toBeTrue();

    expect(fn () => app(BackupService::class)->run(BackupType::Database))->toThrow(BackupException::class, 'backup_in_progress');

    $lock->release();
});

it('archives uploads but leaves out secrets, keys and the backup directory itself', function () {
    // Kaynak kök geçici bir dizindir: test gerçek `storage/app` dizinine dosya yazmaz.
    $base = sys_get_temp_dir().'/ops-files-backup-'.bin2hex(random_bytes(4));
    config(['ops.backup.files_root' => $base]);
    File::ensureDirectoryExists($base.'/public/ops-test');
    File::put($base.'/public/ops-test/logo.webp', 'image');
    File::put($base.'/public/ops-test/.env', 'SECRET=1');
    File::put($base.'/public/ops-test/signing.pem', 'KEY');

    try {
        $run = app(BackupService::class)->run(BackupType::Files);
        $listing = (string) shell_exec('tar -tzf '.escapeshellarg($this->directory.'/'.$run->file_name));

        expect($run->status)->toBe(BackupStatus::Succeeded)
            ->and($run->file_name)->toMatch('/^files-\d{8}-\d{6}\.tar\.gz$/')
            ->and($listing)->toContain('public/ops-test/logo.webp')
            ->and($listing)->not->toContain('.env')
            ->and($listing)->not->toContain('signing.pem');
    } finally {
        File::deleteDirectory($base);
    }
});

it('keeps finished run rows immutable and undeletable', function () {
    $run = app(BackupService::class)->run(BackupType::Database);

    expect(fn () => $run->update(['sha256' => str_repeat('a', 64)]))->toThrow(LogicException::class)
        ->and(fn () => $run->delete())->toThrow(LogicException::class);

    $run = $run->fresh();
    $run->update(['status' => BackupStatus::Pruned]);

    expect($run->fresh()->status)->toBe(BackupStatus::Pruned);
})->skip(fn () => ! mysqlToolsAvailable(), 'mysqldump/mysql not installed');

it('reaps interrupted runs and their partial files before the next backup starts', function () {
    $stale = BackupRun::query()->create(['type' => BackupType::Files, 'trigger' => BackupTrigger::Manual, 'status' => BackupStatus::Running, 'started_at' => now()->subHours(3)]);
    mkdir($this->directory, 0o700, true);
    file_put_contents($this->directory.'/files-20261203-000000.partial', 'half');

    $reaped = app(BackupService::class)->reapInterrupted();

    expect($reaped)->toBe(1)
        ->and($stale->fresh()->status)->toBe(BackupStatus::Failed)
        ->and($stale->fresh()->error_message)->toBe('interrupted')
        ->and(glob($this->directory.'/*.partial'))->toBe([]);
});

it('reaps stale running records when a new backup acquires the lock', function () {
    $stale = BackupRun::query()->create(['type' => BackupType::Files, 'trigger' => BackupTrigger::Manual, 'status' => BackupStatus::Running, 'started_at' => now()->subHours(3)]);

    $run = app(BackupService::class)->run(BackupType::Files);

    expect($stale->fresh()->status)->toBe(BackupStatus::Failed)->and($run->status)->toBe(BackupStatus::Succeeded);
});
