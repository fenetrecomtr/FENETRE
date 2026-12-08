<?php

namespace App\Services\Ops\Backup;

/**
 * Geri yükleme hedefi koruması: yedek, canlı veritabanının üstüne KAZARA yüklenemez.
 *
 * Varsayılan kural: hedef geçerli bir kimlik olmalı, canlı veritabanından FARKLI olmalı ve ad olarak bir
 * doğrulama/test veritabanı olduğunu belli etmeli (`..._restore_check` veya `..._testing[_ek]`). Canlı veritabanının
 * kendisine yükleme yalnız `$allowLive` ile (komuttaki açık bayrak) ve yine bu sınıf üzerinden yapılabilir.
 *
 * Hedef ayrıca bu uygulamanın veritabanı adıyla başlamalıdır (`{uygulama_db}_...`): aynı sunucudaki başka bir
 * uygulamanın (ör. ERP) `..._testing` veritabanı kazara ezilemez.
 */
final class RestoreTargetGuard
{
    private const IDENTIFIER = '/^[A-Za-z0-9_]{1,64}$/D';

    private const SAFE_NAME = '/(_restore_check|_testing(_[a-z0-9]+)?)$/D';

    public function __construct(private readonly BackupSettings $settings) {}

    /** @throws BackupException `target_invalid`, `target_is_live`, `target_not_disposable` */
    public function assertAllowed(string $target, bool $allowLive = false): void
    {
        if (preg_match(self::IDENTIFIER, $target) !== 1) {
            throw BackupException::because('target_invalid');
        }

        if ($target === $this->liveDatabase()) {
            if ($allowLive) {
                return;
            }

            throw BackupException::because('target_is_live');
        }

        if (preg_match(self::SAFE_NAME, $target) !== 1 || ! str_starts_with($target, $this->ownedPrefix())) {
            throw BackupException::because('target_not_disposable');
        }
    }

    /** Uygulamanın şu an bağlı olduğu (canlı) veritabanının adı. */
    public function liveDatabase(): string
    {
        return (string) config('database.connections.'.$this->settings->connection().'.database');
    }

    /** Bu uygulamaya ait veritabanı adlarının ortak öneki: canlı ad, varsa `_testing[_ek]` soneki atılmış hâliyle + `_`. */
    private function ownedPrefix(): string
    {
        return preg_replace('/_testing(_[a-z0-9]+)?$/D', '', $this->liveDatabase()).'_';
    }
}
