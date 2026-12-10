<?php

use App\Enums\Licensing\SigningKeyStatus;
use App\Models\LicenseSigningKey;
use App\Services\Licensing\Exceptions\SigningKeyException;
use App\Services\Licensing\KeyRotation\KeyRotationException;
use App\Services\Licensing\KeyRotation\KeyRotationService;
use App\Services\Licensing\KeyRotation\TrustedKeySet;
use App\Services\Licensing\Release\ReleaseAttributes;
use App\Services\Licensing\Release\ReleasePackageSigner;
use Tests\Feature\Licensing\Support\ContractVerifier;
use Tests\Feature\Licensing\Update\UpdateScenario;

uses(UpdateScenario::class);

beforeEach(function () {
    $this->bootScenario();
    $this->rotation = app(KeyRotationService::class);
    $this->nextKey = $this->installKey('test-next', SigningKeyStatus::Next, '2.0.0');
});
afterEach(fn () => $this->shutdownScenario());

it('keeps signing with the active key while the client is below the minimum client version', function () {
    $this->updateAnswer('update/check', '1.9.9');

    expect($this->license->fresh()->signing_key_id)->toBeNull();
});

it('moves a license to the next key once its client reports a version that embeds the new public key', function () {
    $body = ['key' => $this->license->key, 'domain' => self::DOMAIN, 'version' => '2.0.0'];

    $response = $this->callLicense('update/check', $body)->assertOk();

    // Yeni genel anahtarı taşıyan istemci cevabı yeni anahtarla doğrular; eski anahtar artık geçerli değildir.
    $payload = ContractVerifier::verify($response->json(), $this->nextKey->public_key_pem, $this->license->key, self::DOMAIN, 'update/check');

    expect($payload['kid'])->toBe('test-next')
        ->and($this->license->fresh()->signing_key_id)->toBe($this->nextKey->getKey())
        ->and(fn () => ContractVerifier::verify($response->json(), $this->signingKey->public_key_pem, $this->license->key, self::DOMAIN))->toThrow(RuntimeException::class, 'signature');

    // Sonraki cevaplar (ör. check) de yeni anahtarla imzalı gelir.
    $check = $this->callLicense('check', ['key' => $this->license->key, 'domain' => self::DOMAIN])->assertOk();

    expect(ContractVerifier::verify($check->json(), $this->nextKey->public_key_pem, $this->license->key, self::DOMAIN)['kid'])->toBe('test-next');
});

it('refuses to complete the rotation while licenses have not moved, unless forced', function () {
    expect(fn () => $this->rotation->complete())->toThrow(SigningKeyException::class);

    $this->callLicense('update/check', ['key' => $this->license->key, 'domain' => self::DOMAIN, 'version' => '2.0.0'])->assertOk();
    $result = $this->rotation->complete();

    expect($result['key']->status)->toBe(SigningKeyStatus::Active)->and($result['key']->kid)->toBe('test-next');
});

it('forces the rotation when told to and retires the previous key with a transition window', function () {
    $result = $this->rotation->complete(force: true);

    expect($result['key']->kid)->toBe('test-next')
        ->and($this->signingKey->fresh()->status)->toBe(SigningKeyStatus::Retired)
        ->and($this->signingKey->fresh()->retired_at)->not->toBeNull()
        ->and(LicenseSigningKey::query()->where('status', SigningKeyStatus::Active)->count())->toBe(1);
});

it('still verifies old signatures during the transition window and drops them afterwards', function () {
    $release = $this->publishRelease('1.1.0');
    $oldSignature = ReleaseAttributes::signature($release);
    $oldMessage = ReleasePackageSigner::message('1.1.0', $release->sha256);
    $trusted = app(TrustedKeySet::class);

    $result = $this->rotation->complete(force: true);

    // Rotasyondan hemen sonra: eski anahtarla atılmış imza hâlâ doğrulanır; yayımlanmış sürüm yeni anahtarla yeniden imzalanmıştır.
    expect($result['resigned'])->toBe(1)
        ->and($trusted->verify($oldMessage, $oldSignature)?->kid)->toBe('test-active')
        ->and(ReleaseAttributes::signatureKid($release->fresh()))->toBe('test-next')
        ->and(app(ReleasePackageSigner::class)->verify($release->fresh()))->toBeTrue()
        ->and($trusted->trusts($this->signingKey->fresh()))->toBeTrue();

    // Geçiş penceresi dolunca eski anahtar güven kümesinden çıkar; eski imza artık doğrulanmaz.
    $this->travel(31)->days();

    expect($trusted->verify($oldMessage, $oldSignature))->toBeNull()
        ->and($trusted->trusts($this->signingKey->fresh()))->toBeFalse()
        ->and(app(ReleasePackageSigner::class)->verify($release->fresh()))->toBeTrue();
});

it('honours a configured transition window length', function () {
    config(['licensing.rotation.transition_days' => 3]);
    $this->rotation->complete(force: true);

    $this->travel(2)->days();
    expect(app(TrustedKeySet::class)->trusts($this->signingKey->fresh()))->toBeTrue();

    $this->travel(2)->days();
    expect(app(TrustedKeySet::class)->trusts($this->signingKey->fresh()))->toBeFalse();
});

it('answers with the new key after the rotation and an old pinned client can no longer verify', function () {
    $this->rotation->complete(force: true);

    $response = $this->callLicense('check', ['key' => $this->license->key, 'domain' => self::DOMAIN])->assertOk();

    expect(ContractVerifier::verify($response->json(), $this->nextKey->public_key_pem, $this->license->key, self::DOMAIN)['kid'])->toBe('test-next')
        ->and(fn () => ContractVerifier::verify($response->json(), $this->signingKey->public_key_pem, $this->license->key, self::DOMAIN))->toThrow(RuntimeException::class, 'signature');
});

it('rolls the whole rotation back when the new key cannot sign', function () {
    $this->publishRelease('1.1.0');
    unlink($this->keysDirectory.'/test-next.pem');

    expect(fn () => $this->rotation->complete(force: true))->toThrow(KeyRotationException::class)
        ->and($this->signingKey->fresh()->status)->toBe(SigningKeyStatus::Active)
        ->and($this->nextKey->fresh()->status)->toBe(SigningKeyStatus::Next);
});

it('stages only one next key and only after an active key exists', function () {
    expect(fn () => $this->rotation->stage('another-next', 2048, '3.0.0'))->toThrow(KeyRotationException::class);

    LicenseSigningKey::query()->delete();

    expect(fn () => $this->rotation->stage('another-next', 2048, '3.0.0'))->toThrow(KeyRotationException::class);
});

it('retires only non-active keys and only when no license is bound to them', function () {
    expect(fn () => $this->rotation->retire($this->signingKey))->toThrow(SigningKeyException::class);

    $this->license->forceFill(['signing_key_id' => $this->nextKey->getKey()])->save();
    expect(fn () => $this->rotation->retire($this->nextKey))->toThrow(SigningKeyException::class);

    $this->license->forceFill(['signing_key_id' => null])->save();
    $this->rotation->retire($this->nextKey);

    expect($this->nextKey->fresh()->status)->toBe(SigningKeyStatus::Retired)
        ->and(fn () => $this->rotation->retire($this->nextKey->fresh()))->toThrow(KeyRotationException::class);
});

it('reports the rotation progress and the transition window in the overview', function () {
    $before = $this->rotation->overview()->keyBy(fn (array $row) => $row['key']->kid);

    expect($before['test-next']['remaining_licenses'])->toBe(1)->and($before['test-active']['transition_ends_at'])->toBeNull();

    $this->rotation->complete(force: true);
    $after = $this->rotation->overview()->keyBy(fn (array $row) => $row['key']->kid);

    expect($after['test-active']['transition_ends_at'])->not->toBeNull()->and($after['test-active']['trusted'])->toBeTrue()
        ->and($after['test-next']['remaining_licenses'])->toBeNull();
});
