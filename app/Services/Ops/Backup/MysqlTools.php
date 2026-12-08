<?php

namespace App\Services\Ops\Backup;

use Closure;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;

/**
 * `mysqldump` / `mysql` / `tar` çağrılarının tek kapısı. Komutlar argüman DİZİSİYLE çalışır (kabuk yok, enjeksiyon yok);
 * kimlik bilgisi komut satırında değil, yalnız sahibinin okuyabildiği geçici bir `--defaults-extra-file` içindedir ve
 * iş biter bitmez silinir. Böylece parola süreç listesinde ve kabuk geçmişinde görünmez.
 */
final class MysqlTools
{
    public function __construct(private readonly BackupSettings $settings) {}

    /** @return array{host: ?string, port: ?string, socket: ?string, username: string, password: string, database: string, charset: string} */
    public function connection(): array
    {
        $config = (array) config('database.connections.'.$this->settings->connection());

        return [
            'host' => isset($config['host']) ? (string) $config['host'] : null,
            'port' => isset($config['port']) ? (string) $config['port'] : null,
            'socket' => isset($config['unix_socket']) && $config['unix_socket'] !== '' ? (string) $config['unix_socket'] : null,
            'username' => (string) ($config['username'] ?? ''),
            'password' => (string) ($config['password'] ?? ''),
            'database' => (string) ($config['database'] ?? ''),
            'charset' => (string) ($config['charset'] ?? 'utf8mb4'),
        ];
    }

    /**
     * Tam döküm için `mysqldump` argümanları. `--single-transaction` tutarlı anlık görüntü sağlar (tablo kilidi yok);
     * rutinler, tetikleyiciler ve olaylar dahildir. Parola YOKTUR: `$defaultsFile` ile verilir.
     *
     * @return list<string>
     */
    public function dumpCommand(string $defaultsFile, string $database): array
    {
        return [
            $this->settings->binary('mysqldump'),
            '--defaults-extra-file='.$defaultsFile,
            '--single-transaction',
            '--quick',
            '--skip-lock-tables',
            '--routines',
            '--triggers',
            '--events',
            '--no-tablespaces',
            '--default-character-set=utf8mb4',
            '--set-gtid-purged=OFF',
            $database,
        ];
    }

    /** @return list<string> */
    public function clientCommand(string $defaultsFile, ?string $database = null): array
    {
        $command = [$this->settings->binary('mysql'), '--defaults-extra-file='.$defaultsFile, '--default-character-set=utf8mb4'];

        if ($database !== null) {
            $command[] = $database;
        }

        return $command;
    }

    /**
     * Geçici kimlik dosyasıyla bir işi çalıştırır; dosya her koşulda silinir.
     *
     * @template T
     *
     * @param  Closure(string): T  $callback  Kimlik dosyasının yolunu alır
     * @return T
     */
    public function withDefaultsFile(Closure $callback): mixed
    {
        $path = tempnam(sys_get_temp_dir(), 'opscnf');

        if ($path === false) {
            throw BackupException::because('credentials_file_failed');
        }

        try {
            chmod($path, 0600);
            file_put_contents($path, $this->defaultsContent());

            return $callback($path);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    /** Hazırlanmış, zaman aşımlı süreç. */
    public function process(): PendingProcess
    {
        return Process::timeout($this->settings->timeoutSeconds());
    }

    /** `[client]` bölümü: değerler çift tırnaklıdır ve ters eğik çizgi/tırnak kaçışlanır. */
    private function defaultsContent(): string
    {
        $connection = $this->connection();
        $lines = ['[client]'];

        foreach (['host', 'port', 'socket'] as $key) {
            if ($connection[$key] !== null) {
                $lines[] = $key.'='.$this->quote($connection[$key]);
            }
        }

        $lines[] = 'user='.$this->quote($connection['username']);
        $lines[] = 'password='.$this->quote($connection['password']);

        return implode("\n", $lines)."\n";
    }

    private function quote(string $value): string
    {
        return '"'.str_replace(['\\', '"', "\n", "\r"], ['\\\\', '\\"', '', ''], $value).'"';
    }
}
