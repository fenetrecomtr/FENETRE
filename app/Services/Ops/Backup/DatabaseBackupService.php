<?php

namespace App\Services\Ops\Backup;

use Illuminate\Support\Facades\Log;

/**
 * Veritabanı dökümü: `mysqldump --single-transaction` çıktısı akış olarak gzip'e yazılır (bellekte tutulmaz).
 * Döküm başlamadan önce ve bittikten sonra tablo satır sayıları alınır; geri yükleme doğrulaması dökümün bu iki
 * ölçü arasında kalan tutarlı bir anlık görüntü olduğunu sayımlarla sınar.
 */
final class DatabaseBackupService
{
    private const GZIP_LEVEL = 9;

    public function __construct(
        private readonly BackupSettings $settings,
        private readonly MysqlTools $tools,
        private readonly TableSnapshot $snapshot,
    ) {}

    /** @param  string  $partialPath  Yazılacak yarım (`.partial`) dosya yolu */
    public function create(string $partialPath): BackupArtifact
    {
        $connection = $this->settings->connection();
        $database = $this->tools->connection()['database'];
        $before = $this->snapshot->counts($connection);

        $gzip = gzopen($partialPath, 'wb'.self::GZIP_LEVEL);

        if ($gzip === false) {
            throw BackupException::because('disk_write_failed');
        }

        $written = 0;
        $writeFailed = false;

        try {
            $result = $this->tools->withDefaultsFile(function (string $defaultsFile) use ($database, $gzip, &$written, &$writeFailed) {
                return $this->tools->process()->run(
                    $this->tools->dumpCommand($defaultsFile, $database),
                    function (string $type, string $buffer) use ($gzip, &$written, &$writeFailed): void {
                        if ($type === 'out' && $buffer !== '') {
                            $chunk = gzwrite($gzip, $buffer);

                            // Kısa ya da başarısız yazma (disk dolu) kesik bir dökümün başarılı sayılmasına yol açmasın.
                            if ($chunk === false || $chunk !== strlen($buffer)) {
                                $writeFailed = true;
                            }

                            $written += (int) $chunk;
                        }
                    },
                );
            });
        } finally {
            // Son bloğun boşaltılması (flush) da burada yapılır; başarısızlığı yazma hatası sayılır.
            $writeFailed = ! gzclose($gzip) || $writeFailed;
        }

        if ($writeFailed) {
            throw BackupException::because('disk_write_failed');
        }

        if (! $result->successful() || $written === 0) {
            Log::warning('ops.backup_dump_failed', ['exit_code' => $result->exitCode(), 'stderr' => mb_substr(trim($result->errorOutput()), 0, 500)]);

            throw BackupException::because('dump_failed', 'exit '.$result->exitCode());
        }

        return new BackupArtifact($partialPath, 'sql.gz', $before, $this->snapshot->counts($connection));
    }
}
