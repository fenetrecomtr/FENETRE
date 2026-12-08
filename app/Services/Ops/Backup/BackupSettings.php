<?php

namespace App\Services\Ops\Backup;

/**
 * Yedek yapılandırmasının tek okuma noktası (`config/ops.php` içindeki `backup` bölümü). Tanımlı olmayan anahtarlar
 * güvenli varsayılana düşer; değerler koda gömülmez, ortamdan gelir.
 */
final class BackupSettings
{
    /** Yedek diski (özel, yerel sürücü). */
    public function disk(): string
    {
        return (string) config('ops.backup.disk', 'backups');
    }

    /** Yedeklenen veritabanı bağlantısının adı (varsayılan: uygulamanın ana bağlantısı). */
    public function connection(): string
    {
        return (string) (config('ops.backup.connection') ?? config('database.default'));
    }

    /** @return array{daily: int, weekly: int, monthly: int} */
    public function retention(): array
    {
        return [
            'daily' => max(1, (int) config('ops.backup.retention.daily', 14)),
            'weekly' => max(0, (int) config('ops.backup.retention.weekly', 8)),
            'monthly' => max(0, (int) config('ops.backup.retention.monthly', 12)),
        ];
    }

    /** Geri yükleme doğrulaması için geçici veritabanının adı. */
    public function verifyDatabase(): string
    {
        $configured = config('ops.backup.verify_database');

        if (is_string($configured) && $configured !== '') {
            return $configured;
        }

        return (string) config('database.connections.'.$this->connection().'.database').(string) config('ops.backup.verify_db_suffix', '_restore_check');
    }

    /** Yedek dosyasını şifrelemek için 32 baytlık anahtar; yapılandırılmamışsa null (şifreleme kapalı). */
    public function encryptionKey(): ?string
    {
        $value = config('ops.backup.encryption_key');

        if (! is_string($value) || $value === '') {
            return null;
        }

        $raw = str_starts_with($value, 'base64:') ? base64_decode(substr($value, 7), true) : $value;

        if (! is_string($raw) || strlen($raw) !== SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES) {
            throw BackupException::because('encryption_key_invalid');
        }

        return $raw;
    }

    /** Dış araç adı veya yolu (`mysqldump`, `mysql`, `tar`). */
    public function binary(string $tool): string
    {
        return (string) config("ops.backup.binaries.{$tool}", $tool);
    }

    /** Araç zaman aşımı (saniye). */
    public function timeoutSeconds(): int
    {
        return max(60, (int) config('ops.backup.timeout_seconds', 3600));
    }
}
