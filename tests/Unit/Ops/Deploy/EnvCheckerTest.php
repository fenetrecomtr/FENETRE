<?php

use App\Services\Ops\Deploy\EnvChecker;
use App\Services\Ops\Deploy\EnvCheckResult;
use Tests\Support\OpsDeployFixtures;

/** Geçerli bir üretim ortamı; testler tek tek bozar. */
function opsDeployValidEnv(string $keysDirectory): array
{
    return [
        'APP_NAME' => 'Site', 'APP_ENV' => 'production', 'APP_DEBUG' => 'false',
        'APP_KEY' => 'base64:'.base64_encode(str_repeat('k', 32)), 'APP_URL' => 'https://example.test',
        'DB_DATABASE' => 'db', 'DB_USERNAME' => 'user', 'DB_PASSWORD' => 'pw-secret-value', 'TRUSTED_PROXIES' => '10.0.0.0/8',
        'LICENSE_SIGNING_KEYS_DIRECTORY' => $keysDirectory, 'BACKUP_ENCRYPTION_KEY' => 'base64:'.base64_encode(str_repeat('b', 32)),
        'SESSION_ENCRYPT' => 'true', 'MAIL_MAILER' => 'smtp', 'DB_QUEUE_RETRY_AFTER' => '180', 'BACKUP_DIRECTORY' => '/var/backups/site',
        'LOG_LEVEL' => 'warning', 'SESSION_SECURE_COOKIE' => 'true', 'HSTS_MAX_AGE' => '31536000',
        'SERVER_PORT' => '1113', 'REVERB_PORT' => '443', 'REVERB_SERVER_PORT' => '8113', 'MEILISEARCH_HOST' => 'http://127.0.0.1:7713',
    ];
}

/** @param  list<EnvCheckResult>  $results */
function opsDeployStatusOf(array $results, string $subject, ?string $code = null): ?string
{
    foreach ($results as $result) {
        if ($result->subject === $subject && ($code === null || $result->code === $code)) {
            return $result->status;
        }
    }

    return null;
}

beforeEach(function () {
    $this->work = OpsDeployFixtures::directory();
    $this->keys = $this->work.'/keys';
    mkdir($this->keys, 0o700);
    chmod($this->keys, 0o700);
    file_put_contents($this->keys.'/k1.pem', 'x');
    chmod($this->keys.'/k1.pem', 0o600);
    $this->envFile = $this->work.'/.env';
    file_put_contents($this->envFile, 'A=1');
    chmod($this->envFile, 0o640);
});

afterEach(fn () => OpsDeployFixtures::cleanup($this->work));

it('passes a fully valid production environment', function () {
    $results = (new EnvChecker)->check(opsDeployValidEnv($this->keys), $this->envFile, $this->work);

    expect(EnvChecker::hasFailures($results))->toBeFalse();
});

it('fails on each insecure or missing setting', function (array $override, string $subject, string $code) {
    $results = (new EnvChecker)->check([...opsDeployValidEnv($this->keys), ...$override], $this->envFile, $this->work);

    expect(opsDeployStatusOf($results, $subject, $code))->toBe(EnvCheckResult::Fail)
        ->and(EnvChecker::hasFailures($results))->toBeTrue();
})->with([
    'debug on' => [['APP_DEBUG' => 'true'], 'APP_DEBUG', 'debug_on'],
    'not production' => [['APP_ENV' => 'local'], 'APP_ENV', 'env_not_production'],
    'short app key' => [['APP_KEY' => 'base64:'.'c2hvcnQ='], 'APP_KEY', 'app_key_invalid'],
    'missing app key' => [['APP_KEY' => ''], 'APP_KEY', 'missing'],
    'missing db password' => [['DB_PASSWORD' => ''], 'DB_PASSWORD', 'missing'],
    'http url' => [['APP_URL' => 'http://example.test'], 'APP_URL', 'not_https_url'],
    'wildcard proxies' => [['TRUSTED_PROXIES' => '*'], 'TRUSTED_PROXIES', 'proxies_wildcard'],
    'insecure cookie' => [['SESSION_SECURE_COOKIE' => 'false'], 'SESSION_SECURE_COOKIE', 'cookie_insecure'],
    'missing backup key' => [['BACKUP_ENCRYPTION_KEY' => ''], 'BACKUP_ENCRYPTION_KEY', 'missing'],
    'invalid backup key' => [['BACKUP_ENCRYPTION_KEY' => 'base64:c2hvcnQ='], 'BACKUP_ENCRYPTION_KEY', 'backup_key_invalid'],
    'plain sessions' => [['SESSION_ENCRYPT' => 'false'], 'SESSION_ENCRYPT', 'session_plain'],
    'log mailer' => [['MAIL_MAILER' => 'log'], 'MAIL_MAILER', 'mailer_log'],
    'root database user' => [['DB_USERNAME' => 'root'], 'DB_USERNAME', 'db_user_root'],
    'testing database' => [['DB_DATABASE' => 'site_testing_a'], 'DB_DATABASE', 'db_is_testing'],
    'plain realtime scheme' => [['PANEL_REALTIME_ENABLED' => 'true', 'REVERB_SCHEME' => 'http'], 'REVERB_SCHEME', 'reverb_http'],
    'retry after equals timeout' => [['DB_QUEUE_RETRY_AFTER' => '60'], 'DB_QUEUE_RETRY_AFTER', 'retry_after_low'],
    'foreign port' => [['SERVER_PORT' => '1112'], 'SERVER_PORT', 'port_reserved'],
    'foreign reverb port' => [['REVERB_SERVER_PORT' => '8080'], 'REVERB_SERVER_PORT', 'port_reserved'],
    'foreign search port' => [['MEILISEARCH_HOST' => 'http://127.0.0.1:7700'], 'MEILISEARCH_HOST', 'port_reserved'],
    'app port drift' => [['SERVER_PORT' => '3000'], 'SERVER_PORT', 'port_mismatch'],
    'search port drift' => [['MEILISEARCH_HOST' => 'http://127.0.0.1:7714'], 'MEILISEARCH_HOST', 'port_mismatch'],
]);

it('only warns for verbose logging and disabled HSTS', function () {
    $results = (new EnvChecker)->check([...opsDeployValidEnv($this->keys), 'LOG_LEVEL' => 'debug', 'HSTS_MAX_AGE' => '0'], $this->envFile, $this->work);

    expect(opsDeployStatusOf($results, 'LOG_LEVEL'))->toBe(EnvCheckResult::Warn)
        ->and(opsDeployStatusOf($results, 'HSTS_MAX_AGE'))->toBe(EnvCheckResult::Warn)
        ->and(EnvChecker::hasFailures($results))->toBeFalse();
});

it('fails when secret files and directories are too open', function () {
    chmod($this->keys, 0o755);
    $results = (new EnvChecker)->check(opsDeployValidEnv($this->keys), $this->envFile, $this->work);
    expect(opsDeployStatusOf($results, 'LICENSE_SIGNING_KEYS_DIRECTORY', 'mode_too_open'))->toBe(EnvCheckResult::Fail);

    chmod($this->keys, 0o700);
    chmod($this->keys.'/k1.pem', 0o644);
    $results = (new EnvChecker)->check(opsDeployValidEnv($this->keys), $this->envFile, $this->work);
    expect(opsDeployStatusOf($results, 'LICENSE_SIGNING_KEYS_DIRECTORY', 'key_file_mode'))->toBe(EnvCheckResult::Fail);

    chmod($this->keys.'/k1.pem', 0o600);
    chmod($this->envFile, 0o644);
    $results = (new EnvChecker)->check(opsDeployValidEnv($this->keys), $this->envFile, $this->work);
    expect(opsDeployStatusOf($results, '.env', 'mode_too_open'))->toBe(EnvCheckResult::Fail);
});

it('fails when the key directory is missing or lives inside a release directory', function () {
    $results = (new EnvChecker)->check([...opsDeployValidEnv($this->keys), 'LICENSE_SIGNING_KEYS_DIRECTORY' => $this->work.'/nope'], $this->envFile, $this->work);
    expect(opsDeployStatusOf($results, 'LICENSE_SIGNING_KEYS_DIRECTORY', 'path_missing'))->toBe(EnvCheckResult::Fail);

    $inside = $this->work.'/releases/release-20260101000000/keys';
    mkdir($inside, 0o700, true);
    chmod($inside, 0o700);
    $results = (new EnvChecker)->check([...opsDeployValidEnv($this->keys), 'LICENSE_SIGNING_KEYS_DIRECTORY' => $inside], $this->envFile, $this->work);
    expect(opsDeployStatusOf($results, 'LICENSE_SIGNING_KEYS_DIRECTORY', 'inside_release'))->toBe(EnvCheckResult::Fail);
});

it('parses env file contents without exposing values in messages', function () {
    expect(EnvChecker::parse("A=1\nB=\"two words\"\n# c\nEMPTY=\n"))->toBe(['A' => '1', 'B' => 'two words', 'EMPTY' => '']);

    // Sır değerleri başarısız olan anahtarlara verilir: hata iletileri üretilir ve değerleri içermemelidir.
    $results = (new EnvChecker)->check([...opsDeployValidEnv($this->keys), 'APP_DEBUG' => 'true', 'APP_KEY' => 'base64:token-secret-value', 'BACKUP_ENCRYPTION_KEY' => 'base64:pw-secret-value'], $this->envFile, $this->work);
    $messages = implode(' ', array_map(fn (EnvCheckResult $result): string => $result->message(), $results));

    expect(opsDeployStatusOf($results, 'APP_KEY', 'app_key_invalid'))->toBe(EnvCheckResult::Fail)
        ->and($messages)->not->toContain('pw-secret-value')->not->toContain('token-secret-value');
});

it('warns when the initial admin password is left in the environment or backups live inside the app', function () {
    $results = (new EnvChecker)->check([...opsDeployValidEnv($this->keys), 'ADMIN_PASSWORD' => 'left-over', 'BACKUP_DIRECTORY' => ''], $this->envFile, $this->work);

    expect(opsDeployStatusOf($results, 'ADMIN_PASSWORD', 'admin_password_present'))->toBe(EnvCheckResult::Warn)
        ->and(opsDeployStatusOf($results, 'BACKUP_DIRECTORY', 'backup_dir_inside_app'))->toBe(EnvCheckResult::Warn)
        ->and(EnvChecker::hasFailures($results))->toBeFalse();
});

it('checks compiled assets and the storage link of a release directory', function () {
    $release = $this->work.'/release';
    mkdir($release.'/public/build', 0o755, true);

    $missing = (new EnvChecker)->check(opsDeployValidEnv($this->keys), $this->envFile, $this->work, false, $release);
    expect(opsDeployStatusOf($missing, 'public/build', 'build_missing'))->toBe(EnvCheckResult::Fail)
        ->and(opsDeployStatusOf($missing, 'public/storage', 'storage_link_missing'))->toBe(EnvCheckResult::Fail);

    file_put_contents($release.'/public/build/manifest.json', '{}');
    symlink($this->work, $release.'/public/storage');

    $present = (new EnvChecker)->check(opsDeployValidEnv($this->keys), $this->envFile, $this->work, false, $release);
    expect(EnvChecker::hasFailures($present))->toBeFalse();
});

it('verifies the required PHP extensions in the running interpreter', function () {
    config(['ops.deploy.php_extensions' => ['json', 'definitely_missing_extension']]);

    $results = (new EnvChecker)->check(opsDeployValidEnv($this->keys), $this->envFile, $this->work, false, null, true);

    expect(opsDeployStatusOf($results, 'ext-json', 'extension_loaded'))->toBe(EnvCheckResult::Ok)
        ->and(opsDeployStatusOf($results, 'ext-definitely_missing_extension', 'extension_missing'))->toBe(EnvCheckResult::Fail);
});
