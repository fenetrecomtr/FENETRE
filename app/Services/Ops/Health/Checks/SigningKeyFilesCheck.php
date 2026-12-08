<?php

namespace App\Services\Ops\Health\Checks;

use App\Services\Licensing\SigningKeyManager;
use App\Services\Ops\Health\HealthCheck;
use App\Services\Ops\Health\HealthCheckKey;
use App\Services\Ops\Health\HealthResult;

/**
 * Özel anahtar dosyalarının güvenliği: dizin proje dışında mı, dosyalar okunabilir mi, izinler sıkı mı,
 * genel anahtar parmak iziyle eşleşiyor mu. Denetimi `SigningKeyManager::health()` yapar; burada yalnız
 * bulgu kodları (anahtar adı, yol ve içerik değil) ölçü olarak sunulur.
 */
final class SigningKeyFilesCheck implements HealthCheck
{
    /** Yalnız izin gevşekliği bildiren bulgu kodları: erişim bozuk değil, ama sıkılaştırılmalı. */
    private const PERMISSION_CODES = ['directory_permissions', 'file_permissions'];

    public function __construct(private readonly SigningKeyManager $keys) {}

    public function key(): HealthCheckKey
    {
        return HealthCheckKey::SigningKeyFiles;
    }

    public function run(): HealthResult
    {
        $codes = array_values(array_unique(array_map(fn (array $issue): string => $issue['code'], $this->keys->health())));

        if ($codes === []) {
            return HealthResult::ok();
        }

        $metrics = ['issues' => implode(',', $codes)];
        $blocking = array_values(array_diff($codes, self::PERMISSION_CODES));

        return $blocking === []
            ? HealthResult::warning('permissions_loose', $metrics)
            : HealthResult::critical($blocking[0], $metrics);
    }
}
