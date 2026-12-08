<?php

use App\Enums\Licensing\SigningKeyStatus;
use App\Models\LicenseSigningKey;
use App\Services\Licensing\AnswerSigner;
use App\Services\Licensing\Exceptions\SigningKeyException;
use App\Services\Licensing\SigningKeyManager;
use Illuminate\Database\UniqueConstraintViolationException;
use Tests\Feature\Licensing\Support\ContractVerifier;
use Tests\Feature\Licensing\Support\InteractsWithLicenseServer;

uses(InteractsWithLicenseServer::class);

beforeEach(function () {
    $this->bootLicenseServer();
    $this->manager = app(SigningKeyManager::class);
});
afterEach(fn () => $this->shutdownLicenseServer());

it('generates a key pair with a 0400 private file and stores only the public key', function () {
    LicenseSigningKey::query()->delete();
    unlink($this->keysDirectory.'/test-active.pem');

    $key = $this->manager->generate('first-key', 2048);

    $path = $this->keysDirectory.'/first-key.pem';

    expect($key->status)->toBe(SigningKeyStatus::Active)
        ->and(decoct(fileperms($path) & 0777))->toBe('400')
        ->and($key->public_key_pem)->toContain('BEGIN PUBLIC KEY')->not->toContain('PRIVATE')
        ->and(json_encode(LicenseSigningKey::query()->get()))->not->toContain('PRIVATE KEY')
        ->and($key->fingerprint)->toBe($this->manager->fingerprint(openssl_pkey_get_details(openssl_pkey_get_private(file_get_contents($path)))['key']))
        ->and($this->manager->health())->toBe([]);
});

it('refuses a second active key and requires a client version for the next key', function () {
    expect(fn () => $this->manager->generate('another', 2048))->toThrow(SigningKeyException::class)
        ->and(fn () => $this->manager->generate('another', 2048, next: true))->toThrow(SigningKeyException::class)
        ->and(fn () => $this->manager->generate('Bad Kid!', 2048, next: true, minClientVersion: '2.0.0'))->toThrow(SigningKeyException::class)
        ->and(fn () => $this->manager->generate('weak', 1024, next: true, minClientVersion: '2.0.0'))->toThrow(SigningKeyException::class);
});

it('adds the next key without touching the active one', function () {
    $next = $this->manager->generate('next-key', 2048, next: true, minClientVersion: '2.0.0');

    expect($next->status)->toBe(SigningKeyStatus::Next)->and($next->min_client_version)->toBe('2.0.0')
        ->and($this->manager->activeKey()->kid)->toBe('test-active');
});

it('rejects key directories inside the project or relative paths', function (string $directory) {
    config(['licensing.signing.keys_directory' => $directory]);

    expect(fn () => $this->manager->generate('k', 2048, next: true, minClientVersion: '2.0.0'))->toThrow(SigningKeyException::class);
})->with([
    'storage' => fn () => storage_path('app/keys'),
    'public' => fn () => public_path('keys'),
    'project root' => fn () => base_path(),
    'relative' => 'relative/keys',
    'traversal' => fn () => sys_get_temp_dir().'/a/../b',
    'empty' => '',
]);

it('writes no key file when the directory is unsafe', function () {
    config(['licensing.signing.keys_directory' => storage_path('app/keys-test')]);

    try {
        $this->manager->generate('k', 2048, next: true, minClientVersion: '2.0.0');
    } catch (SigningKeyException) {
    }

    expect(is_dir(storage_path('app/keys-test')))->toBeFalse();
});

it('enforces a single active key in the database', function () {
    expect(fn () => LicenseSigningKey::factory()->active()->create())->toThrow(UniqueConstraintViolationException::class);
});

it('flags loose permissions, missing files and mismatching keys as unhealthy', function () {
    chmod($this->keysDirectory.'/test-active.pem', 0644);
    expect(collect($this->manager->health())->pluck('code')->all())->toContain('file_permissions');

    chmod($this->keysDirectory.'/test-active.pem', 0400);
    chmod($this->keysDirectory, 0755);
    expect(collect($this->manager->health())->pluck('code')->all())->toBe(['directory_permissions']);

    chmod($this->keysDirectory, 0700);
    $this->signingKey->update(['fingerprint' => str_repeat('0', 64)]);
    expect(collect($this->manager->health())->pluck('code')->all())->toBe(['fingerprint_mismatch']);

    unlink($this->keysDirectory.'/test-active.pem');
    expect(collect($this->manager->health())->pluck('code')->all())->toBe(['file_missing']);
});

it('reports health through the console command with a failing exit code', function () {
    $this->artisan('license:keys:check')->assertSuccessful();

    chmod($this->keysDirectory.'/test-active.pem', 0640);

    $this->artisan('license:keys:check')->assertFailed();
});

it('generates keys through the console command and prints only the public part', function () {
    LicenseSigningKey::query()->delete();

    $this->artisan('license:keys:generate', ['--kid' => 'cli-key', '--bits' => 2048])
        ->expectsOutputToContain('BEGIN PUBLIC KEY')
        ->doesntExpectOutputToContain('PRIVATE KEY')
        ->assertSuccessful();

    expect(LicenseSigningKey::query()->where('kid', 'cli-key')->exists())->toBeTrue();
});

it('lets a passphrase protected key sign when the passphrase file is configured', function () {
    $passphraseFile = sys_get_temp_dir().'/license-pass-'.uniqid();
    file_put_contents($passphraseFile, "correct horse\n");
    chmod($passphraseFile, 0400);
    config(['licensing.signing.passphrase_file' => $passphraseFile]);
    LicenseSigningKey::query()->delete();
    unlink($this->keysDirectory.'/test-active.pem');

    $key = $this->manager->generate('protected', 2048);
    $envelope = app(AnswerSigner::class)->sign(['action' => 'check'], null, 'req');

    expect(file_get_contents($this->keysDirectory.'/protected.pem'))->toContain('ENCRYPTED')
        ->and(openssl_verify($envelope['payload'], base64_decode($envelope['signature']), $key->public_key_pem, OPENSSL_ALGO_SHA256))->toBe(1);

    unlink($passphraseFile);
});

describe('rotation (cohort model)', function () {
    beforeEach(function () {
        $this->next = $this->installKey('test-next', SigningKeyStatus::Next, '2.0.0');
        $this->license = $this->makeLicense();
        $this->body = ['key' => $this->license->key, 'domain' => 'erp.example.test'];
    });

    it('moves a license to the next key only for a client at or above the minimum version', function () {
        expect($this->manager->promoteToNextKey($this->license, '1.9.9'))->toBeFalse()
            ->and($this->license->fresh()->signing_key_id)->toBeNull()
            ->and($this->manager->promoteToNextKey($this->license, '2.0.0'))->toBeTrue()
            ->and($this->license->fresh()->signing_key_id)->toBe($this->next->getKey())
            ->and($this->manager->promoteToNextKey($this->license, '2.1.0'))->toBeFalse();
    });

    it('signs with the new key after promotion and the old key cannot verify it', function () {
        $this->manager->promoteToNextKey($this->license, '2.0.0');

        $envelope = $this->callLicense('activate', $this->body)->assertOk()->json();
        $payload = ContractVerifier::verify($envelope, $this->next->public_key_pem, $this->license->key, 'erp.example.test');

        expect($payload['kid'])->toBe('test-next')
            ->and(fn () => ContractVerifier::verify($envelope, $this->signingKey->public_key_pem, $this->license->key, 'erp.example.test'))
            ->toThrow(RuntimeException::class, 'signature');
    });

    it('keeps signing unmigrated licenses with the active key', function () {
        expect($this->answer('activate', $this->body)['kid'])->toBe('test-active');
    });

    it('activates the next key only after every license moved, unless forced', function () {
        expect(fn () => $this->manager->activate($this->next))->toThrow(SigningKeyException::class);

        $this->manager->promoteToNextKey($this->license, '2.0.0');
        $activated = $this->manager->activate($this->next);

        expect($activated->status)->toBe(SigningKeyStatus::Active)
            ->and($this->signingKey->fresh()->status)->toBe(SigningKeyStatus::Retired)
            ->and($this->signingKey->fresh()->retired_at)->not->toBeNull()
            ->and(LicenseSigningKey::query()->where('status', SigningKeyStatus::Active)->count())->toBe(1);
    });

    it('can force activation with licenses remaining', function () {
        expect($this->manager->activate($this->next, force: true)->status)->toBe(SigningKeyStatus::Active);
    });

    it('does not retire a key while licenses are bound to it and never the active key', function () {
        $this->manager->promoteToNextKey($this->license, '2.0.0');

        expect(fn () => $this->manager->retire($this->next))->toThrow(SigningKeyException::class)
            ->and(fn () => $this->manager->retire($this->signingKey))->toThrow(SigningKeyException::class);

        $this->license->forceFill(['signing_key_id' => null])->save();

        expect($this->manager->retire($this->next)->status)->toBe(SigningKeyStatus::Retired);
    });

    it('counts the licenses still on the old key and ignores revoked ones', function () {
        $this->makeLicense(['status' => 'revoked']);

        expect($this->manager->remainingLicenseCount($this->next))->toBe(1);

        $this->manager->promoteToNextKey($this->license, '2.0.0');

        expect($this->manager->remainingLicenseCount($this->next))->toBe(0);
    });
});
