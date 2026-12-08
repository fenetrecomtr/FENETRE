<?php

use Tests\Support\OpsDeployFixtures;

beforeEach(function () {
    $this->work = OpsDeployFixtures::directory();
    $this->keys = $this->work.'/keys';
    mkdir($this->keys, 0o700);
    chmod($this->keys, 0o700);
    $this->envFile = $this->work.'/.env';
});

afterEach(fn () => OpsDeployFixtures::cleanup($this->work));

/** @param  array<string, string>  $override */
function opsDeployWriteEnv(string $file, string $keys, array $override = []): void
{
    $values = [
        'APP_ENV' => 'production', 'APP_DEBUG' => 'false', 'APP_KEY' => 'base64:'.base64_encode(str_repeat('z', 32)),
        'APP_URL' => 'https://example.test', 'DB_DATABASE' => 'db', 'DB_USERNAME' => 'user', 'DB_PASSWORD' => 'super-secret-pw',
        'TRUSTED_PROXIES' => '127.0.0.1', 'LICENSE_SIGNING_KEYS_DIRECTORY' => $keys, 'BACKUP_ENCRYPTION_KEY' => 'base64:'.base64_encode(str_repeat('b', 32)), 'SESSION_ENCRYPT' => 'true', 'MAIL_MAILER' => 'smtp', 'DB_QUEUE_RETRY_AFTER' => '180',
        'LOG_LEVEL' => 'warning', 'SESSION_SECURE_COOKIE' => 'true', 'HSTS_MAX_AGE' => '31536000', 'SERVER_PORT' => '1113',
        ...$override,
    ];

    file_put_contents($file, implode("\n", array_map(fn (string $key, string $value): string => "{$key}=\"{$value}\"", array_keys($values), $values))."\n");
    chmod($file, 0o640);
}

it('exits successfully for a valid production file and never prints secret values', function () {
    opsDeployWriteEnv($this->envFile, $this->keys);

    $this->artisan('ops:env:check', ['--env-file' => $this->envFile, '--root' => $this->work])
        ->doesntExpectOutputToContain('super-secret-pw')
        ->doesntExpectOutputToContain(base64_encode(str_repeat('b', 32)))
        ->assertSuccessful();
});

it('exits with failure when debug is on or a secret path is too open', function () {
    opsDeployWriteEnv($this->envFile, $this->keys, ['APP_DEBUG' => 'true']);
    $this->artisan('ops:env:check', ['--env-file' => $this->envFile])->assertFailed();

    opsDeployWriteEnv($this->envFile, $this->keys);
    chmod($this->keys, 0o755);
    $this->artisan('ops:env:check', ['--env-file' => $this->envFile])->assertFailed();
});

it('treats warnings as failures only in strict mode', function () {
    opsDeployWriteEnv($this->envFile, $this->keys, ['LOG_LEVEL' => 'debug']);

    $this->artisan('ops:env:check', ['--env-file' => $this->envFile])->assertSuccessful();
    $this->artisan('ops:env:check', ['--env-file' => $this->envFile, '--strict' => true])->assertFailed();
});

it('fails when the env file does not exist', function () {
    $this->artisan('ops:env:check', ['--env-file' => $this->work.'/missing'])->assertFailed();
});
