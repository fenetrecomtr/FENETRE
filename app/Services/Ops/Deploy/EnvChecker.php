<?php

namespace App\Services\Ops\Deploy;

use Dotenv\Dotenv;

/**
 * Üretim `.env` doğrulayıcısı. Dosyayı ayrıştırır; zorunlu anahtarları, güvenli bayrakları, sır dosyası
 * izinlerini ve port düzenini denetler. Çıktıya ve günlüğe hiçbir ortam DEĞERİ yazılmaz; yalnız anahtar adı,
 * durum ve (sır olmayan) sayısal ayrıntı taşınır.
 */
final class EnvChecker
{
    /**
     * @param  array<string, string>  $env  Ayrıştırılmış ortam değerleri
     * @param  string|null  $envFile  `.env` dosyası (izin denetimi için); null ise atlanır
     * @param  string|null  $deployRoot  Sürüm dizini kökü; verilirse sır yolları `releases/` dışında olmalıdır
     * @param  bool  $probePorts  Portların başka bir süreç tarafından dinlenip dinlenmediğine bakar
     * @param  string|null  $releaseDir  Denetlenen sürüm dizini; verilirse derlenmiş varlıklar ve `public/storage` bağı sınanır
     * @param  bool  $extensions  Gerekli PHP uzantılarını (çalışan PHP'de) sınar
     * @param  bool  $allowTestDatabase  Veritabanı adında `_testing` bulunmasına izin verir (yalnız yayın provası)
     * @return list<EnvCheckResult>
     */
    public function check(array $env, ?string $envFile = null, ?string $deployRoot = null, bool $probePorts = false, ?string $releaseDir = null, bool $extensions = false, bool $allowTestDatabase = false): array
    {
        $results = [];

        if ($envFile !== null) {
            $results[] = $this->fileMode('.env', $envFile, (int) config('ops.deploy.env_file_max_mode'));
        }

        foreach ((array) config('ops.deploy.env_required') as $key) {
            $results[] = trim($env[$key] ?? '') === ''
                ? new EnvCheckResult($key, EnvCheckResult::Fail, 'missing')
                : new EnvCheckResult($key, EnvCheckResult::Ok, 'present');
        }

        array_push(
            $results,
            ...$this->flags($env),
            ...$this->productionSafety($env, $allowTestDatabase),
            ...$this->backupSettings($env),
            ...$this->queueTimeouts($env),
            ...$this->secretPaths($env, $deployRoot),
            ...$this->ports($env, $probePorts),
            ...($releaseDir === null ? [] : $this->releaseArtifacts($releaseDir)),
            ...($extensions ? $this->phpExtensions() : []),
        );

        return $results;
    }

    /** @param  list<EnvCheckResult>  $results */
    public static function hasFailures(array $results): bool
    {
        return array_any($results, fn (EnvCheckResult $result): bool => $result->status === EnvCheckResult::Fail);
    }

    /**
     * `.env` metnini ayrıştırır.
     *
     * @return array<string, string>
     */
    public static function parse(string $contents): array
    {
        return array_map(fn (?string $value): string => (string) $value, Dotenv::parse($contents));
    }

    /**
     * @param  array<string, string>  $env
     * @return list<EnvCheckResult>
     */
    private function flags(array $env): array
    {
        $results = [];
        $add = function (string $key, bool $good, string $okCode, string $badCode, string $badStatus = EnvCheckResult::Fail) use (&$results): void {
            $results[] = $good
                ? new EnvCheckResult($key, EnvCheckResult::Ok, $okCode)
                : new EnvCheckResult($key, $badStatus, $badCode);
        };

        $add('APP_ENV', ($env['APP_ENV'] ?? '') === 'production', 'env_production', 'env_not_production');
        $add('APP_DEBUG', ! filter_var($env['APP_DEBUG'] ?? 'false', FILTER_VALIDATE_BOOLEAN), 'debug_off', 'debug_on');
        $add('APP_KEY', $this->isValidAppKey($env['APP_KEY'] ?? ''), 'app_key_valid', 'app_key_invalid');
        $add('APP_URL', str_starts_with(strtolower($env['APP_URL'] ?? ''), 'https://'), 'https_url', 'not_https_url');
        $add('TRUSTED_PROXIES', trim($env['TRUSTED_PROXIES'] ?? '') !== '*', 'proxies_restricted', 'proxies_wildcard');
        $add('LOG_LEVEL', ! in_array(strtolower($env['LOG_LEVEL'] ?? 'debug'), ['debug', 'info'], true), 'log_level_ok', 'log_level_verbose', EnvCheckResult::Warn);
        $add('SESSION_SECURE_COOKIE', filter_var($env['SESSION_SECURE_COOKIE'] ?? false, FILTER_VALIDATE_BOOLEAN), 'cookie_secure', 'cookie_insecure');
        $add('HSTS_MAX_AGE', (int) ($env['HSTS_MAX_AGE'] ?? 31536000) > 0, 'hsts_on', 'hsts_off', EnvCheckResult::Warn);

        return $results;
    }

    /**
     * Üretimde güvensiz sayılan kalıplar: şifresiz oturum, günlüğe yazan e-posta sürücüsü, ayrıcalıklı veritabanı
     * kullanıcısı, test veritabanı, açıkta kalan ilk yönetici parolası ve şifresiz gerçek zamanlı kanal.
     *
     * @param  array<string, string>  $env
     * @return list<EnvCheckResult>
     */
    private function productionSafety(array $env, bool $allowTestDatabase): array
    {
        $results = [];
        $add = function (string $key, bool $good, string $okCode, string $badCode, string $badStatus = EnvCheckResult::Fail) use (&$results): void {
            $results[] = new EnvCheckResult($key, $good ? EnvCheckResult::Ok : $badStatus, $good ? $okCode : $badCode);
        };

        $add('SESSION_ENCRYPT', filter_var($env['SESSION_ENCRYPT'] ?? false, FILTER_VALIDATE_BOOLEAN), 'session_encrypted', 'session_plain');
        $add('MAIL_MAILER', ! in_array(strtolower($env['MAIL_MAILER'] ?? 'log'), ['log', 'array', ''], true), 'mailer_real', 'mailer_log');
        $add('DB_USERNAME', strtolower(trim($env['DB_USERNAME'] ?? '')) !== 'root', 'db_user_unprivileged', 'db_user_root');
        $add('DB_DATABASE', $allowTestDatabase || ! str_contains(strtolower($env['DB_DATABASE'] ?? ''), '_testing'), 'db_not_testing', 'db_is_testing');
        $add('ADMIN_PASSWORD', trim($env['ADMIN_PASSWORD'] ?? '') === '', 'admin_password_cleared', 'admin_password_present', EnvCheckResult::Warn);

        if (filter_var($env['PANEL_REALTIME_ENABLED'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $add('REVERB_SCHEME', strtolower($env['REVERB_SCHEME'] ?? 'http') === 'https', 'reverb_https', 'reverb_http');
        }

        return $results;
    }

    /**
     * Yedek anahtarı biçimi ve yedek dizininin uygulama dizininin dışında olması.
     *
     * @param  array<string, string>  $env
     * @return list<EnvCheckResult>
     */
    private function backupSettings(array $env): array
    {
        $results = [];
        $key = trim($env['BACKUP_ENCRYPTION_KEY'] ?? '');

        if ($key !== '') {
            $raw = str_starts_with($key, 'base64:') ? base64_decode(substr($key, 7), true) : $key;
            $valid = is_string($raw) && strlen($raw) === SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES;
            $results[] = new EnvCheckResult('BACKUP_ENCRYPTION_KEY', $valid ? EnvCheckResult::Ok : EnvCheckResult::Fail, $valid ? 'backup_key_valid' : 'backup_key_invalid');
        }

        $directory = trim($env['BACKUP_DIRECTORY'] ?? '');
        $inside = $directory === '' || str_starts_with(rtrim($directory, '/').'/', rtrim(base_path(), '/').'/');
        $results[] = new EnvCheckResult('BACKUP_DIRECTORY', $inside ? EnvCheckResult::Warn : EnvCheckResult::Ok, $inside ? 'backup_dir_inside_app' : 'backup_dir_outside_app');

        return $results;
    }

    /**
     * `retry_after`, işçi zaman aşımından en az pay kadar büyük olmalıdır; aksi halde uzun iş bitmeden yeniden alınır.
     *
     * @param  array<string, string>  $env
     * @return list<EnvCheckResult>
     */
    private function queueTimeouts(array $env): array
    {
        $timeout = (int) config('ops.deploy.worker_timeout');
        $margin = (int) config('ops.deploy.retry_after_margin');
        $retryAfter = (int) ($env['DB_QUEUE_RETRY_AFTER'] ?? 90);

        return [new EnvCheckResult(
            'DB_QUEUE_RETRY_AFTER',
            $retryAfter >= $timeout + $margin ? EnvCheckResult::Ok : EnvCheckResult::Fail,
            $retryAfter >= $timeout + $margin ? 'retry_after_ok' : 'retry_after_low',
            ['value' => $retryAfter, 'min' => $timeout + $margin],
        )];
    }

    /**
     * Sürüm dizinindeki derlenmiş varlıklar ve depolama bağı.
     *
     * @return list<EnvCheckResult>
     */
    private function releaseArtifacts(string $releaseDir): array
    {
        $dir = rtrim($releaseDir, '/');
        $manifest = is_file($dir.'/public/build/manifest.json');
        $storage = is_link($dir.'/public/storage');

        return [
            new EnvCheckResult('public/build', $manifest ? EnvCheckResult::Ok : EnvCheckResult::Fail, $manifest ? 'build_present' : 'build_missing'),
            new EnvCheckResult('public/storage', $storage ? EnvCheckResult::Ok : EnvCheckResult::Fail, $storage ? 'storage_link_present' : 'storage_link_missing'),
        ];
    }

    /**
     * Çalışan PHP'de gerekli uzantılar ve `disable_functions` içindeki süreç işlevleri (yedek/PDF komut satırı işçisinde çalışır).
     *
     * @return list<EnvCheckResult>
     */
    private function phpExtensions(): array
    {
        $results = [];

        foreach ((array) config('ops.deploy.php_extensions') as $extension) {
            $loaded = extension_loaded((string) $extension);
            $results[] = new EnvCheckResult('ext-'.$extension, $loaded ? EnvCheckResult::Ok : EnvCheckResult::Fail, $loaded ? 'extension_loaded' : 'extension_missing');
        }

        $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));
        $blocked = array_intersect(['proc_open', 'popen', 'exec'], $disabled);
        $results[] = new EnvCheckResult('disable_functions', $blocked === [] ? EnvCheckResult::Ok : EnvCheckResult::Warn, $blocked === [] ? 'process_functions_ok' : 'process_functions_blocked', ['functions' => implode(', ', $blocked)]);

        return $results;
    }

    /** `base64:` önekli 32 baytlık (AES-256) uygulama anahtarı. */
    private function isValidAppKey(string $key): bool
    {
        if (! str_starts_with($key, 'base64:')) {
            return false;
        }

        $decoded = base64_decode(substr($key, 7), true);

        return $decoded !== false && strlen($decoded) === 32;
    }

    /**
     * @param  array<string, string>  $env
     * @return list<EnvCheckResult>
     */
    private function secretPaths(array $env, ?string $deployRoot): array
    {
        $results = [];

        foreach ((array) config('ops.deploy.secret_paths') as $key => $rule) {
            $path = trim($env[$key] ?? '');

            if ($path === '') {
                // Boşsa zorunlu listesindeki anahtarlar zaten başarısız sayılır; isteğe bağlı olanlar atlanır.
                continue;
            }

            $isDirectory = $rule['type'] === 'directory';

            if (! ($isDirectory ? is_dir($path) : is_file($path))) {
                $results[] = new EnvCheckResult($key, EnvCheckResult::Fail, 'path_missing');

                continue;
            }

            $results[] = $this->fileMode($key, $path, (int) $rule['max_mode']);
            $results[] = $this->outsideReleases($key, $path, $deployRoot);

            if ($isDirectory) {
                foreach (glob(rtrim($path, '/').'/*.pem') ?: [] as $file) {
                    $results[] = $this->fileMode($key, $file, 0o600, 'key_file_mode');
                }
            }
        }

        return $results;
    }

    /** İzin biti üst sınırdan fazlaysa (ör. grup/dünya okuyabiliyorsa) başarısız. */
    private function fileMode(string $subject, string $path, int $maxMode, string $failCode = 'mode_too_open'): EnvCheckResult
    {
        if (! file_exists($path)) {
            return new EnvCheckResult($subject, EnvCheckResult::Fail, 'path_missing');
        }

        $mode = fileperms($path) & 0o777;

        if (($mode & ~$maxMode) !== 0) {
            return new EnvCheckResult($subject, EnvCheckResult::Fail, $failCode, ['mode' => decoct($mode), 'max' => decoct($maxMode)]);
        }

        return new EnvCheckResult($subject, EnvCheckResult::Ok, 'mode_ok', ['mode' => decoct($mode)]);
    }

    /** Sır yolu sürüm dizinlerinin içinde olamaz: sürüm budanınca ya da paketlenince anahtar kaybolur/sızar. */
    private function outsideReleases(string $subject, string $path, ?string $deployRoot): EnvCheckResult
    {
        if ($deployRoot !== null) {
            $releases = rtrim((string) realpath($deployRoot), '/').'/releases/';

            if (str_starts_with(((string) realpath($path)).'/', $releases)) {
                return new EnvCheckResult($subject, EnvCheckResult::Fail, 'inside_release');
            }
        }

        return new EnvCheckResult($subject, EnvCheckResult::Ok, 'outside_release');
    }

    /**
     * @param  array<string, string>  $env
     * @return list<EnvCheckResult>
     */
    private function ports(array $env, bool $probe): array
    {
        $ports = (array) config('ops.ports');
        $reserved = (array) config('ops.reserved_foreign_ports');

        $declared = array_filter([
            'SERVER_PORT' => ['value' => $env['SERVER_PORT'] ?? null, 'expected' => $ports['app']],
            // Tarayıcıya dönük port (üretimde 443) yalnızca yasak portlar açısından denetlenir.
            'REVERB_PORT' => ['value' => $env['REVERB_PORT'] ?? null, 'expected' => null],
            'REVERB_SERVER_PORT' => ['value' => $env['REVERB_SERVER_PORT'] ?? null, 'expected' => $ports['reverb']],
            'MEILISEARCH_HOST' => ['value' => parse_url($env['MEILISEARCH_HOST'] ?? '', PHP_URL_PORT) ?: null, 'expected' => $ports['meilisearch']],
        ], fn (array $entry): bool => $entry['value'] !== null && $entry['value'] !== '');

        $results = [];

        foreach ($declared as $key => $entry) {
            $port = (int) $entry['value'];

            $results[] = match (true) {
                in_array($port, $reserved, true) => new EnvCheckResult($key, EnvCheckResult::Fail, 'port_reserved', ['port' => $port]),
                $entry['expected'] !== null && $port !== (int) $entry['expected'] => new EnvCheckResult($key, EnvCheckResult::Fail, 'port_mismatch', ['port' => $port, 'expected' => (int) $entry['expected']]),
                default => new EnvCheckResult($key, EnvCheckResult::Ok, 'port_ok', ['port' => $port]),
            };
        }

        if ($probe) {
            foreach (['app', 'reverb', 'meilisearch'] as $name) {
                $results[] = $this->probe('PORT_'.strtoupper($name), (int) $ports[$name]);
            }
        }

        return $results;
    }

    /** Port yerel makinede dinleniyorsa uyarı verir (kendi hizmetimiz de olabilir; karar operatöre aittir). */
    private function probe(string $subject, int $port): EnvCheckResult
    {
        $socket = @fsockopen('127.0.0.1', $port, $errorCode, $errorMessage, 0.3);

        if ($socket === false) {
            return new EnvCheckResult($subject, EnvCheckResult::Ok, 'port_free', ['port' => $port]);
        }

        fclose($socket);

        return new EnvCheckResult($subject, EnvCheckResult::Warn, 'port_in_use', ['port' => $port]);
    }
}
