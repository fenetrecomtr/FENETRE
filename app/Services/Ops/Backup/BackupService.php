<?php

namespace App\Services\Ops\Backup;

use App\Models\Ops\BackupRun;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Yedek orkestrasyonu: kilit -> kayıt -> üretim -> (isteğe bağlı şifreleme) -> SHA-256 -> atomik adlandırma ->
 * manifest -> kayıt güncelleme. Aynı anda tek yedek çalışır. Dosya önce `.partial` olarak yazılır, yalnız
 * bütünüyle bittiğinde son adına taşınır; hata halinde yarım dosya silinir ve kayıt `failed` olur.
 */
class BackupService
{
    /** Eşzamanlı yedeği engelleyen kilidin adı. */
    private const LOCK = 'ops-backup';

    /** Kilit ömrünün alt sınırı (saniye); gerçek ömür, ayarlı süreç zaman aşımından türetilir. */
    private const MIN_LOCK_SECONDS = 3600;

    /** Üretim zaman aşımına ek pay (saniye): sayım, şifreleme ve özet hesabı süreç zaman aşımının dışındadır. */
    private const LOCK_MARGIN_SECONDS = 1800;

    public function __construct(
        private readonly BackupSettings $settings,
        private readonly BackupStorage $storage,
        private readonly DatabaseBackupService $database,
        private readonly FilesBackupService $files,
        private readonly BackupCipher $cipher,
        private readonly BackupNotifier $notifier,
    ) {}

    /**
     * Tek tür yedek alır. Hata halinde de kayıt döner (`failed`); yalnız kilit alınamazsa istisna fırlatır.
     *
     * @throws BackupException `backup_in_progress`
     */
    public function run(BackupType $type, BackupTrigger $trigger = BackupTrigger::Manual, ?User $actor = null): BackupRun
    {
        // Kilit, tek bir yedeğin olası en uzun süresinden kısa olamaz: düşerse ikinci çalışma süren yedeği 'kesildi' sayardı.
        $lock = Cache::lock(self::LOCK, max(self::MIN_LOCK_SECONDS, $this->settings->timeoutSeconds() * 2 + self::LOCK_MARGIN_SECONDS));

        if (! $lock->get()) {
            throw BackupException::because('backup_in_progress');
        }

        try {
            $this->reapInterrupted();

            return $this->execute($type, $trigger, $actor);
        } finally {
            $lock->release();
        }
    }

    /**
     * Çökmüş (işçi öldürüldü, zaman aşımı) yedeklerin artıklarını temizler. Kilit alındığına göre başka hiçbir yedek
     * çalışmıyordur: `running` kalan her kayıt yarım kalmıştır; `failed` yapılır ve `.partial` dosyaları silinir.
     */
    public function reapInterrupted(): int
    {
        $count = BackupRun::query()->where('status', BackupStatus::Running)->update([
            'status' => BackupStatus::Failed,
            'error_message' => 'interrupted',
            'finished_at' => now(),
        ]);

        foreach (glob($this->storage->directory().'/*.partial') ?: [] as $partial) {
            @unlink($partial);
        }

        return $count;
    }

    /**
     * Veritabanı ve dosya yedeğini art arda alır (iki ayrı kayıt).
     *
     * @return list<BackupRun>
     */
    public function runAll(BackupTrigger $trigger = BackupTrigger::Manual, ?User $actor = null): array
    {
        return array_map(fn (BackupType $type): BackupRun => $this->run($type, $trigger, $actor), BackupType::cases());
    }

    private function execute(BackupType $type, BackupTrigger $trigger, ?User $actor): BackupRun
    {
        $started = hrtime(true);

        $run = BackupRun::query()->create([
            'type' => $type,
            'trigger' => $trigger,
            'status' => BackupStatus::Running,
            'started_at' => now(),
            'created_by' => $actor?->getKey(),
        ]);

        $partial = null;
        $encryptedPartial = null;
        $finalPath = null;

        try {
            $directory = $this->storage->directory();
            $key = $this->settings->encryptionKey();
            $base = $this->uniqueBaseName($type, $directory);
            $partial = $directory.'/'.$base.'.partial';

            $artifact = $type === BackupType::Database ? $this->database->create($partial) : $this->files->create($partial);

            $extension = $artifact->extension;
            $finalName = $base.'.'.$extension;

            if ($key !== null) {
                $encryptedPartial = $directory.'/'.$base.'.enc.partial';
                $this->cipher->encrypt($artifact->path, $encryptedPartial, $key);
                unlink($artifact->path);
                $partial = $encryptedPartial;
                $finalName .= '.enc';
            }

            $target = $this->storage->path($finalName);
            $this->storage->secure($partial);

            if (! rename($partial, $target)) {
                throw BackupException::because('disk_write_failed');
            }

            $partial = null;
            $finalPath = $target;
            $sha256 = hash_file('sha256', $finalPath) ?: throw BackupException::because('file_unreadable');
            $size = (int) filesize($finalPath);
            $counts = $artifact->countsAfter;

            $metadata = [
                'file_name' => $finalName,
                'size_bytes' => $size,
                'sha256' => $sha256,
                'compression' => 'gzip',
                'is_encrypted' => $key !== null,
                'database_name_hash' => hash('sha256', (string) config('database.connections.'.$this->settings->connection().'.database')),
                'tables_count' => $type === BackupType::Database ? count($counts) : null,
                'rows_estimate' => $type === BackupType::Database ? array_sum($counts) : null,
                'migration_batch' => $type === BackupType::Database ? (int) DB::connection($this->settings->connection())->table('migrations')->max('batch') : null,
                'app_version' => (string) config('version.current'),
            ];

            $this->writeManifest($run, $metadata, $artifact);

            $run->update([
                ...$metadata,
                'status' => BackupStatus::Succeeded,
                'finished_at' => now(),
                'duration_ms' => $this->elapsed($started),
            ]);
        } catch (Throwable $exception) {
            // Son ada taşındıktan sonra hata oluştuysa dosya ve manifesti yetim kalmaz (kayıt `failed`, bütçeleme görmez).
            $this->discard($partial, $encryptedPartial, $finalPath, $finalPath === null ? null : $this->storage->manifestPath(basename($finalPath)));
            $reason = $exception instanceof BackupException ? $exception->reason : 'unexpected';

            if (! $exception instanceof BackupException) {
                Log::error('ops.backup_unexpected', ['run' => $run->public_id, 'exception' => $exception::class, 'message' => $exception->getMessage()]);
            }

            $run->update(['status' => BackupStatus::Failed, 'error_message' => $reason, 'finished_at' => now(), 'duration_ms' => $this->elapsed($started)]);
            $this->notifier->failed($run);
        }

        return $run;
    }

    /** `db-20261203-101500` biçiminde, diskte henüz bulunmayan taban ad. */
    private function uniqueBaseName(BackupType $type, string $directory): string
    {
        $base = $type->filePrefix().'-'.now()->format('Ymd-His');
        $candidate = $base;

        for ($counter = 2; glob($directory.'/'.$candidate.'.*') !== [] && $counter < 100; $counter++) {
            $candidate = $base.'-'.$counter;
        }

        return $candidate;
    }

    /**
     * Doğrulamanın dayanacağı manifest: dosya özeti ve (veritabanı için) tablo başına satır sayısı aralığı.
     *
     * @param  array<string, mixed>  $metadata
     */
    private function writeManifest(BackupRun $run, array $metadata, BackupArtifact $artifact): void
    {
        $tables = [];

        foreach ($artifact->countsAfter as $table => $after) {
            $before = $artifact->countsBefore[$table] ?? $after;
            $tables[$table] = ['min' => min($before, $after), 'max' => max($before, $after)];
        }

        $manifest = [
            'run' => $run->public_id,
            'type' => $run->type->value,
            'file_name' => $metadata['file_name'],
            'sha256' => $metadata['sha256'],
            'size_bytes' => $metadata['size_bytes'],
            'encrypted' => $metadata['is_encrypted'],
            'app_version' => $metadata['app_version'],
            'migration_batch' => $metadata['migration_batch'],
            'created_at' => now()->toIso8601String(),
            'tables' => $tables,
        ];

        $path = $this->storage->manifestPath((string) $metadata['file_name']);
        if (file_put_contents($path, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) === false) {
            throw BackupException::because('disk_write_failed');
        }

        $this->storage->secure($path);
    }

    private function discard(?string ...$paths): void
    {
        foreach ($paths as $path) {
            if ($path !== null && is_file($path)) {
                unlink($path);
            }
        }
    }

    private function elapsed(int $started): int
    {
        return (int) round((hrtime(true) - $started) / 1_000_000);
    }
}
