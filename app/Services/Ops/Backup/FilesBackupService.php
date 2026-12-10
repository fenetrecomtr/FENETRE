<?php

namespace App\Services\Ops\Backup;

use Illuminate\Support\Facades\Log;

/**
 * Dosya yedeği: yüklenen/özel dosyalar (`storage/app/private`, `storage/app/public`) tek `tar.gz` arşivine alınır.
 *
 * Arşive girmeyenler: yedek dizininin kendisi (yedek kendini yedeklemez), `.env*` ve `auth.json` (sırlar),
 * `*.pem`/`*.key` (imza ve TLS anahtarları ayrı, çevrimdışı yedeklenir), `.gitkeep`. `storage/logs`, önbellek,
 * oturum ve derlenmiş görünümler zaten kapsam dışıdır (yalnız iki veri dizini alınır).
 */
final class FilesBackupService
{
    /** `storage/app` altında arşivlenen dizinler. */
    private const INCLUDED = ['private', 'public'];

    /** Dışlama kalıpları (tar `--exclude`); sır ve yeniden üretilebilir dosyalar yedeğe girmez. */
    private const EXCLUDED_PATTERNS = ['.env', '.env.*', 'auth.json', '*.pem', '*.key', '.gitkeep', '.DS_Store'];

    public function __construct(
        private readonly BackupSettings $settings,
        private readonly BackupStorage $storage,
        private readonly MysqlTools $tools,
    ) {}

    public function create(string $partialPath): BackupArtifact
    {
        $base = (string) (config('ops.backup.files_root') ?: storage_path('app'));
        $directories = array_values(array_filter(self::INCLUDED, fn (string $name): bool => is_dir($base.'/'.$name)));

        if ($directories === []) {
            throw BackupException::because('nothing_to_archive');
        }

        $result = $this->tools->process()->run($this->command($partialPath, $base, $directories));

        if (! $result->successful()) {
            Log::warning('ops.backup_archive_failed', ['exit_code' => $result->exitCode(), 'stderr' => mb_substr(trim($result->errorOutput()), 0, 500)]);

            throw BackupException::because('archive_failed', 'exit '.$result->exitCode());
        }

        return new BackupArtifact($partialPath, 'tar.gz');
    }

    /**
     * @param  list<string>  $directories
     * @return list<string>
     */
    public function command(string $partialPath, string $base, array $directories): array
    {
        $excludes = array_map(fn (string $pattern): string => '--exclude='.$pattern, self::EXCLUDED_PATTERNS);
        $excludes[] = '--exclude='.$this->backupDirectoryRelativeToBase($base);

        return [$this->settings->binary('tar'), '-czf', $partialPath, ...$excludes, '-C', $base, ...$directories];
    }

    /** Yedek dizininin `storage/app` köküne göre yolu: yedek diski bu ağacın içindeyse arşive girmesin. */
    private function backupDirectoryRelativeToBase(string $base): string
    {
        $directory = realpath($this->storage->directory()) ?: $this->storage->directory();
        $root = rtrim((string) (realpath($base) ?: $base), '/').'/';

        return str_starts_with($directory.'/', $root) ? substr($directory, strlen($root)) : '.ops-backup-outside-tree';
    }
}
