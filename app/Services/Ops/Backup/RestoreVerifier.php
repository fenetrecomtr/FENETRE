<?php

namespace App\Services\Ops\Backup;

use App\Models\Ops\BackupRun;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Yedeğin gerçekten geri yüklenebildiğini kanıtlar. Yedek, üretimden tamamen ayrı bir doğrulama veritabanına
 * yüklenir (hedef `RestoreTargetGuard` ile korunur) ve şunlar sınanır:
 *
 *  1. dosya SHA-256 özeti kayıtla VE manifestle eşleşir (bozuk/oynanmış dosya hiç yüklenmeden reddedilir),
 *  2. döküm hatasız yüklenir,
 *  3. tablo kümesi manifestteki kümeyle birebir aynıdır,
 *  4. `migrations` tablosu yedek anındaki en yüksek batch'e sahiptir,
 *  5. her tablonun satır sayısı, yedek sırasında ölçülen [önce, sonra] aralığındadır
 *     (hızlı değişen tablolar yalnız varlık olarak sınanır).
 *
 * Doğrulama veritabanı her koşulda silinir. Sonuç `backup_runs` kaydına (`verified` / `verify_failed`) yazılır.
 */
class RestoreVerifier
{
    /** Satırları sürekli değişen tablolar: yedek anıyla sayım karşılaştırması anlamsızdır, yalnız varlık sınanır. */
    private const VOLATILE_TABLES = ['sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'health_check_results', 'api_request_logs', 'backup_runs'];

    /** Eşzamanlı doğrulamayı engelleyen kilit: iki doğrulama aynı `*_restore_check` veritabanını silip kurardı. */
    public const LOCK = 'ops-backup-verify';

    public const LOCK_SECONDS = 7200;

    /** Özette tutulan en çok uyuşmazlık sayısı. */
    private const MAX_MISMATCHES = 20;

    /** Doğrulama veritabanını okuyan ayrı bağlantının adı: ana bağlantıdan (ve açık işleminden) bağımsızdır. */
    private const VERIFY_CONNECTION = 'ops_restore_verify';

    public function __construct(
        private readonly BackupSettings $settings,
        private readonly BackupStorage $storage,
        private readonly RestoreTargetGuard $guard,
        private readonly DatabaseRestorer $restorer,
        private readonly TableSnapshot $snapshot,
        private readonly MysqlTools $tools,
        private readonly BackupNotifier $notifier,
        private readonly BackupCipher $cipher,
    ) {}

    /**
     * @throws BackupException `verify_in_progress` — başka bir doğrulama sürüyorsa; `file_missing` — dosya yoksa
     *                         (ör. kuyrukta beklerken budandı). İkisinde de kayıt değiştirilmez.
     */
    public function verify(BackupRun $run): BackupRun
    {
        if (! $run->hasFile()) {
            throw BackupException::because('file_missing');
        }

        $lock = Cache::lock(self::LOCK, self::LOCK_SECONDS);

        if (! $lock->get()) {
            throw BackupException::because('verify_in_progress');
        }

        try {
            return $this->performVerification($run);
        } finally {
            $lock->release();
        }
    }

    private function performVerification(BackupRun $run): BackupRun
    {
        $started = hrtime(true);
        $summary = ['checks' => []];
        $failure = null;

        try {
            $this->checksum($run, $summary);
            $run->type === BackupType::Database ? $this->verifyDatabase($run, $summary) : $this->verifyArchive($run, $summary);
        } catch (BackupException $exception) {
            $failure = $exception->reason;
        } catch (Throwable $exception) {
            Log::error('ops.verify_unexpected', ['run' => $run->public_id, 'exception' => $exception::class, 'message' => $exception->getMessage()]);
            $failure = 'unexpected';
        }

        $summary['duration_ms'] = (int) round((hrtime(true) - $started) / 1_000_000);

        if ($failure === null) {
            $run->update(['status' => BackupStatus::Verified, 'verified_at' => now(), 'verify_summary' => $summary, 'error_message' => null]);

            return $run;
        }

        $summary['failure'] = $failure;
        $run->update(['status' => BackupStatus::VerifyFailed, 'verify_summary' => $summary, 'error_message' => $failure]);
        $this->notifier->verificationFailed($run);

        return $run;
    }

    /** @param  array<string, mixed>  $summary */
    private function checksum(BackupRun $run, array &$summary): void
    {
        $matches = $this->restorer->checksumMatches($run);
        $summary['checks']['checksum'] = $matches;

        if (! $matches) {
            throw BackupException::because('checksum_mismatch');
        }
    }

    /** @param  array<string, mixed>  $summary */
    private function verifyDatabase(BackupRun $run, array &$summary): void
    {
        $target = $this->settings->verifyDatabase();
        $this->guard->assertAllowed($target);

        $manifest = $this->restorer->manifest($run);
        $expected = is_array($manifest['tables'] ?? null) ? $manifest['tables'] : [];

        if ($expected === []) {
            throw BackupException::because('manifest_missing');
        }

        $this->restorer->recreate($target);

        try {
            $this->restorer->load($run, $target);
            $summary['checks']['restore'] = true;

            $connection = $this->openVerifyConnection($target);
            $restored = $this->snapshot->counts($connection, $target);
            $summary['tables_restored'] = count($restored);

            $mismatches = $this->compareTables($expected, $restored);
            $summary['checks']['tables'] = $mismatches['tables'] === [];

            $batch = $this->restoredBatch($connection);
            $summary['checks']['migrations'] = $batch === (int) $run->migration_batch;

            $summary['checks']['rows'] = $mismatches['rows'] === [];
            $summary['mismatches'] = array_slice([...$mismatches['tables'], ...$mismatches['rows']], 0, self::MAX_MISMATCHES);

            foreach (['tables' => 'table_set_mismatch', 'migrations' => 'migrations_mismatch', 'rows' => 'row_count_mismatch'] as $check => $reason) {
                if ($summary['checks'][$check] !== true) {
                    throw BackupException::because($reason);
                }
            }
        } finally {
            // Bağlantı kapanmadan DROP DATABASE, açık bağlantıların tuttuğu meta veri kilidinde beklerdi.
            DB::purge(self::VERIFY_CONNECTION);
            $this->restorer->drop($target);
        }
    }

    /**
     * Doğrulama veritabanını okumak için ana bağlantıdan bağımsız, kendi otomatik işlemli bağlantıyı açar.
     * Ana bağlantı bir işlemin içindeyse (ör. testler) o işlemin kilitleri doğrulama veritabanını kilitlemez.
     */
    private function openVerifyConnection(string $database): string
    {
        DB::purge(self::VERIFY_CONNECTION);
        DB::connectUsing(self::VERIFY_CONNECTION, [...(array) config('database.connections.'.$this->settings->connection()), 'database' => $database]);

        return self::VERIFY_CONNECTION;
    }

    /**
     * Dosya yedeği: arşiv okunabilir mi? (şifreliyse önce çözülür, `tar -tzf` listeleme hatasız bitmelidir.)
     *
     * @param  array<string, mixed>  $summary
     */
    private function verifyArchive(BackupRun $run, array &$summary): void
    {
        $path = $this->storage->path((string) $run->file_name);
        $decrypted = null;

        try {
            if ($run->is_encrypted) {
                $key = $this->settings->encryptionKey() ?? throw BackupException::because('encryption_key_missing');
                $decrypted = $this->storage->temporaryDirectory().'/verify-'.Str::lower(Str::random(12)).'.tar.gz';
                $this->cipher->decrypt($path, $decrypted, $key);
                $path = $decrypted;
            }

            $result = $this->tools->process()->run([$this->settings->binary('tar'), '-tzf', $path]);
            $summary['checks']['archive'] = $result->successful();

            if (! $result->successful()) {
                throw BackupException::because('archive_unreadable');
            }
        } finally {
            if ($decrypted !== null && is_file($decrypted)) {
                unlink($decrypted);
            }
        }
    }

    /**
     * @param  array<string, array{min: int, max: int}>  $expected
     * @param  array<string, int>  $restored
     * @return array{tables: list<string>, rows: list<string>}
     */
    private function compareTables(array $expected, array $restored): array
    {
        $tables = [];
        $rows = [];

        // Gerçek tablo adları bağlantı önekini taşır; değişken tablo listesi de aynı önekle karşılaştırılır.
        $prefix = DB::connection($this->settings->connection())->getTablePrefix();
        $volatile = array_map(fn (string $table): string => $prefix.$table, self::VOLATILE_TABLES);

        foreach (array_diff(array_keys($expected), array_keys($restored)) as $missing) {
            $tables[] = 'missing:'.$missing;
        }

        foreach (array_diff(array_keys($restored), array_keys($expected)) as $extra) {
            $tables[] = 'extra:'.$extra;
        }

        foreach ($expected as $table => $range) {
            if (! isset($restored[$table]) || in_array($table, $volatile, true)) {
                continue;
            }

            if ($restored[$table] < $range['min'] || $restored[$table] > $range['max']) {
                $rows[] = "rows:{$table}:{$restored[$table]}!={$range['min']}..{$range['max']}";
            }
        }

        return ['tables' => $tables, 'rows' => $rows];
    }

    private function restoredBatch(string $connection): int
    {
        return (int) DB::connection($connection)->table((string) config('database.migrations.table', 'migrations'))->max('batch');
    }
}
