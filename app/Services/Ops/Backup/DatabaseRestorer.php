<?php

namespace App\Services\Ops\Backup;

use App\Models\Ops\BackupRun;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Bir veritabanı yedeğini hedef veritabanına yükler: dosya özetini doğrular, gerekirse şifreyi çözer, gzip'i açar ve
 * `mysql` istemcisine akıtır. Hedef her seferinde baştan oluşturulur (DROP + CREATE). Hedef güvenliği
 * `RestoreTargetGuard` çağıranın sorumluluğundadır; bu sınıf yalnız yükleme mekaniğini bilir.
 */
final class DatabaseRestorer
{
    private const CHUNK_BYTES = 1_048_576;

    public function __construct(
        private readonly BackupSettings $settings,
        private readonly BackupStorage $storage,
        private readonly BackupCipher $cipher,
        private readonly MysqlTools $tools,
    ) {}

    /** Yedek dosyasının SHA-256 özeti kayıtla ve manifestle eşleşiyor mu? */
    public function checksumMatches(BackupRun $run): bool
    {
        $path = $this->storage->path((string) $run->file_name);

        if (! is_file($path)) {
            throw BackupException::because('file_missing');
        }

        $actual = hash_file('sha256', $path);

        return $actual !== false && $run->sha256 !== null && hash_equals($run->sha256, $actual) && $this->manifestChecksum($run) === $actual;
    }

    /** @return array<string, mixed> Yedeğin manifesti (yoksa boş). */
    public function manifest(BackupRun $run): array
    {
        $path = $this->storage->manifestPath((string) $run->file_name);
        $decoded = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        return is_array($decoded) ? $decoded : [];
    }

    /** Hedef veritabanını silip yeniden oluşturur. */
    public function recreate(string $database): void
    {
        $quoted = '`'.str_replace('`', '``', $database).'`';
        $sql = "DROP DATABASE IF EXISTS {$quoted}; CREATE DATABASE {$quoted} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;";

        $result = $this->tools->withDefaultsFile(fn (string $defaults) => $this->tools->process()->run([...$this->tools->clientCommand($defaults), '--execute='.$sql]));

        if (! $result->successful()) {
            Log::warning('ops.restore_prepare_failed', ['stderr' => mb_substr(trim($result->errorOutput()), 0, 500)]);

            throw BackupException::because('target_unavailable');
        }
    }

    /** Hedef veritabanını siler (doğrulama sonrası temizlik). */
    public function drop(string $database): void
    {
        $quoted = '`'.str_replace('`', '``', $database).'`';

        $result = $this->tools->withDefaultsFile(fn (string $defaults) => $this->tools->process()->run([...$this->tools->clientCommand($defaults), '--execute=DROP DATABASE IF EXISTS '.$quoted]));

        // Temizlik hatası doğrulama sonucunu bozmamalı (çağıran finally içinde); yalnız günlüğe yazılır.
        if (! $result->successful()) {
            Log::warning('ops.restore_cleanup_failed', ['stderr' => mb_substr(trim($result->errorOutput()), 0, 500)]);
        }
    }

    /** Dökümü (var olan, boş) hedef veritabanına yükler. */
    public function load(BackupRun $run, string $database): void
    {
        $this->withPreparedDump($run, fn (string $sql) => $this->feed($sql, $database));
    }

    /**
     * Hedef veritabanını yeniden oluşturup yedeği yükler. Şifre çözme ve açma işlemi hedef silinmeden ÖNCE bitirilir:
     * yedek açılamıyorsa (anahtar eksik, bozuk dosya) mevcut veritabanına dokunulmaz.
     */
    public function restore(BackupRun $run, string $database): void
    {
        $this->withPreparedDump($run, function (string $sql) use ($database): void {
            $this->recreate($database);
            $this->feed($sql, $database);
        });
    }

    /** @param  callable(string): void  $use  Açılmış SQL dosyasının yolunu alır; iş bitince geçici dosyalar silinir. */
    private function withPreparedDump(BackupRun $run, callable $use): void
    {
        $temporary = $this->storage->temporaryDirectory();
        $token = Str::lower(Str::random(12));
        $plainGzip = $this->storage->path((string) $run->file_name);
        $decrypted = null;
        $sql = $temporary.'/restore-'.$token.'.sql';

        try {
            if ($run->is_encrypted) {
                $key = $this->settings->encryptionKey() ?? throw BackupException::because('encryption_key_missing');
                $decrypted = $temporary.'/restore-'.$token.'.sql.gz';
                $this->cipher->decrypt($plainGzip, $decrypted, $key);
                $plainGzip = $decrypted;
            }

            $this->gunzip($plainGzip, $sql);
            $use($sql);
        } finally {
            foreach ([$decrypted, $sql] as $path) {
                if ($path !== null && is_file($path)) {
                    unlink($path);
                }
            }
        }
    }

    private function manifestChecksum(BackupRun $run): ?string
    {
        $sha = $this->manifest($run)['sha256'] ?? null;

        return is_string($sha) ? $sha : null;
    }

    private function gunzip(string $source, string $destination): void
    {
        $input = gzopen($source, 'rb');
        $output = fopen($destination, 'wb');

        if ($input === false || $output === false) {
            throw BackupException::because('file_unreadable');
        }

        chmod($destination, 0600);

        try {
            while (! gzeof($input)) {
                $chunk = gzread($input, self::CHUNK_BYTES);

                if ($chunk === false || ($chunk !== '' && fwrite($output, $chunk) !== strlen($chunk))) {
                    throw BackupException::because('decompress_failed');
                }
            }
        } finally {
            gzclose($input);
            fclose($output);
        }
    }

    private function feed(string $sqlPath, string $database): void
    {
        $stream = fopen($sqlPath, 'rb');

        if ($stream === false) {
            throw BackupException::because('file_unreadable');
        }

        try {
            $result = $this->tools->withDefaultsFile(fn (string $defaults) => $this->tools->process()
                ->input($stream)
                ->run($this->tools->clientCommand($defaults, $database)));
        } finally {
            fclose($stream);
        }

        if (! $result->successful()) {
            Log::warning('ops.restore_load_failed', ['stderr' => mb_substr(trim($result->errorOutput()), 0, 500)]);

            throw BackupException::because('restore_failed');
        }
    }
}
