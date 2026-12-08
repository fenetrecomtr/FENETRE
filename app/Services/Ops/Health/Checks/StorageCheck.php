<?php

namespace App\Services\Ops\Health\Checks;

use App\Services\Ops\Health\HealthCheck;
use App\Services\Ops\Health\HealthCheckKey;
use App\Services\Ops\Health\HealthResult;
use Illuminate\Support\Str;

/** `storage/` yazılabilirliği: geçici dosya yaz-oku-sil. Dosya adı rastgeledir, içerik sırsızdır. */
final class StorageCheck implements HealthCheck
{
    public function key(): HealthCheckKey
    {
        return HealthCheckKey::Storage;
    }

    public function run(): HealthResult
    {
        $directory = storage_path('framework');

        if (! is_dir($directory) || ! is_writable($directory)) {
            return HealthResult::critical('not_writable');
        }

        $path = $directory.'/.health-'.Str::random(12);
        $payload = Str::random(24);

        try {
            $written = file_put_contents($path, $payload);
            $read = is_file($path) ? file_get_contents($path) : false;
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }

        return $written !== false && $read === $payload ? HealthResult::ok() : HealthResult::critical('roundtrip_failed');
    }
}
