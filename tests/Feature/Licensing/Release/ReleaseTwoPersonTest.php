<?php

use App\Enums\Licensing\ReleaseStatus;
use App\Jobs\Licensing\ProcessReleasePackage;
use App\Models\License;
use App\Models\LicenseRelease;
use App\Models\User;
use App\Services\Licensing\Release\OfflineReleaseSignature;
use App\Services\Licensing\Release\ReleaseApproval;
use App\Services\Licensing\Release\ReleaseDraft;
use App\Services\Licensing\Release\ReleaseException;
use App\Services\Licensing\Release\ReleasePublisher;
use App\Services\Licensing\Release\ReleaseSelector;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\ExpectationFailedException;
use Tests\Feature\Licensing\Release\Support\BuildsPackages;
use Tests\Feature\Licensing\Support\InteractsWithLicenseServer;

uses(InteractsWithLicenseServer::class, BuildsPackages::class);

/** Closure'ın `ReleaseException` ile ve beklenen neden koduyla reddedildiğini doğrular. */
expect()->extend('toBeRejectedBecause', function (string $reason) {
    try {
        ($this->value)();
    } catch (ReleaseException $exception) {
        expect($exception->reason)->toBe($reason);

        return $this;
    }

    throw new ExpectationFailedException("Expected a ReleaseException with reason [{$reason}].");
});

beforeEach(function () {
    $this->bootLicenseServer();
    $this->bootPackages();
    config(['licensing.release.require_two_person' => true]);
    $this->publisher = app(ReleasePublisher::class);
});
afterEach(function () {
    $this->shutdownPackages();
    $this->shutdownLicenseServer();
});

/** Çevrimdışı sürüm anahtarı: genel anahtar dosyası yapılandırılır, özel anahtar yalnız testte kalır. */
function offlineKey(): OpenSSLAsymmetricKey
{
    $private = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    $file = sys_get_temp_dir().'/offline-release-'.bin2hex(random_bytes(4)).'.pem';
    file_put_contents($file, openssl_pkey_get_details($private)['key']);
    // Geçici anahtar dosyası süreç bitince silinir (temp dizinde artık bırakılmaz).
    register_shutdown_function(static fn (): bool => @unlink($file));
    config(['licensing.release.verification_key_file' => $file]);

    return $private;
}

function offlineSignatureFor(OpenSSLAsymmetricKey $private, LicenseRelease $release): string
{
    openssl_sign(OfflineReleaseSignature::message($release->version, (string) $release->sha256), $signature, $private, OPENSSL_ALGO_SHA256);

    return base64_encode($signature);
}

it('hands a replaced draft over to the new uploader so the two-person rule cannot be bypassed', function () {
    $first = User::factory()->admin()->create();
    $second = User::factory()->admin()->create();

    test()->actingAs($first);
    $this->publisher->register('1.2.0', $this->buildPackage('1.2.0'), '1.2.0.zip');

    test()->actingAs($second);
    $release = $this->publisher->register('1.2.0', $this->buildPackage('1.2.0', ['extra.txt' => 'changed']), '1.2.0.zip');

    expect($release->created_by)->toBe($second->getKey())
        ->and(app(ReleaseApproval::class)->forbidsSelfApproval($second, $release))->toBeTrue()
        ->and(app(ReleaseApproval::class)->forbidsSelfApproval($first, $release))->toBeFalse()
        ->and(fn () => $this->publisher->publish($release, $second))->toBeRejectedBecause('self_approval');
});

it('forbids self approval even without a second authorized account while the rule is required', function () {
    $solo = User::factory()->owner()->create();
    test()->actingAs($solo);
    $release = $this->publisher->register('1.2.0', $this->buildPackage('1.2.0'), '1.2.0.zip');

    expect(fn () => $this->publisher->publish($release))->toBeRejectedBecause('self_approval');

    config(['licensing.release.require_two_person' => false]);
    expect($this->publisher->publish($release)->status)->toBe(ReleaseStatus::Published);
});

it('lets another user publish what somebody else uploaded', function () {
    $uploader = User::factory()->admin()->create();
    $approver = User::factory()->admin()->create();
    test()->actingAs($uploader);
    $release = $this->publisher->register('1.2.0', $this->buildPackage('1.2.0'), '1.2.0.zip');

    expect($this->publisher->publish($release, $approver)->status)->toBe(ReleaseStatus::Published);
});

it('requires a verified offline signature for command-line publishing', function () {
    $release = $this->publisher->register('1.2.0', $this->buildPackage('1.2.0'), '1.2.0.zip');

    expect(fn () => $this->publisher->publish($release))->toBeRejectedBecause('offline_signature_required');

    $private = offlineKey();
    app(OfflineReleaseSignature::class)->attach($release, offlineSignatureFor($private, $release));

    expect($this->publisher->publish($release->refresh())->status)->toBe(ReleaseStatus::Published);
});

it('lets a solo uploader publish once the offline signature is verified', function () {
    $solo = User::factory()->owner()->create();
    test()->actingAs($solo);
    $release = $this->publisher->register('1.2.0', $this->buildPackage('1.2.0'), '1.2.0.zip');
    $private = offlineKey();

    app(OfflineReleaseSignature::class)->attach($release, offlineSignatureFor($private, $release));

    expect(app(ReleaseApproval::class)->forbidsSelfApproval($solo, $release->refresh()))->toBeFalse()
        ->and($this->publisher->publish($release)->status)->toBe(ReleaseStatus::Published);
});

it('rejects an offline signature made by another key, for another digest or without a configured key', function () {
    $release = $this->publisher->register('1.2.0', $this->buildPackage('1.2.0'), '1.2.0.zip');
    $offline = app(OfflineReleaseSignature::class);

    expect(fn () => $offline->attach($release, base64_encode('x')))->toBeRejectedBecause('offline_key_missing');

    $private = offlineKey();
    $other = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);

    expect(fn () => $offline->attach($release, offlineSignatureFor($other, $release)))->toBeRejectedBecause('offline_signature_invalid')
        ->and(fn () => $offline->attach($release, 'not base64 !!'))->toBeRejectedBecause('offline_signature_invalid')
        ->and(OfflineReleaseSignature::isVerified($release->refresh()))->toBeFalse();

    $stale = offlineSignatureFor($private, $release);
    $release->forceFill(['sha256' => str_repeat('a', 64)])->save();

    expect(fn () => $offline->attach($release, $stale))->toBeRejectedBecause('offline_signature_invalid');
});

it('drops the offline signature when the package is replaced', function () {
    $release = $this->publisher->register('1.2.0', $this->buildPackage('1.2.0'), '1.2.0.zip');
    app(OfflineReleaseSignature::class)->attach($release, offlineSignatureFor(offlineKey(), $release));

    $replaced = $this->publisher->register('1.2.0', $this->buildPackage('1.2.0', ['extra.txt' => 'changed']), '1.2.0.zip');

    expect(OfflineReleaseSignature::isVerified($replaced))->toBeFalse();
});

it('registers the package as processing and inspects it in a queued job', function () {
    Queue::fake();

    $release = $this->publisher->register('1.2.0', $this->buildPackage('1.2.0'), '1.2.0.zip');

    expect($release->status)->toBe(ReleaseStatus::Processing)->and($release->sha256)->toBeNull();
    Queue::assertPushed(ProcessReleasePackage::class, fn (ProcessReleasePackage $job): bool => $job->releaseId === $release->getKey());

    (new ProcessReleasePackage($release->getKey()))->handle($this->publisher);

    expect($release->refresh()->status)->toBe(ReleaseStatus::Draft)->and($release->sha256)->toHaveLength(64);
});

it('fails an unsafe package in the job and keeps no file for it', function () {
    Queue::fake();
    $release = $this->publisher->register('1.2.0', $this->buildPackage('1.3.0'), '1.2.0.zip');

    $this->publisher->process($release);

    expect($release->refresh()->status)->toBe(ReleaseStatus::Failed)
        ->and($release->failure_reason)->toBe('version_mismatch')
        ->and($release->package_path)->toBeNull();
});

it('marks a package whose job crashed or whose file vanished as failed instead of leaving it processing', function () {
    Queue::fake();
    $release = $this->publisher->register('1.2.0', $this->buildPackage('1.2.0'), '1.2.0.zip');
    Storage::disk('releases')->delete($release->package_path);

    $this->publisher->process($release);

    expect($release->refresh()->status)->toBe(ReleaseStatus::Failed)->and($release->failure_reason)->toBe('processing_failed');
});

it('writes the new package before removing the old one when the same version is uploaded again', function () {
    $first = $this->publisher->register('1.2.0', $this->buildPackage('1.2.0'), 'first.zip');
    expect(Storage::disk('releases')->exists('1.2.0/first.zip'))->toBeTrue();

    $second = $this->publisher->register('1.2.0', $this->buildPackage('1.2.0', ['extra.txt' => 'x']), 'second.zip');

    expect(Storage::disk('releases')->exists('1.2.0/first.zip'))->toBeFalse()
        ->and(Storage::disk('releases')->exists('1.2.0/second.zip'))->toBeTrue()
        ->and($second->getKey())->toBe($first->getKey());
});

it('offers a canary release only to a stable share of licenses and keeps each answer stable', function () {
    config(['licensing.release.require_two_person' => false]);
    $release = $this->publisher->register('1.2.0', $this->buildPackage('1.2.0'), '1.2.0.zip', new ReleaseDraft(rolloutPercent: 50));
    $this->publisher->publish($release);
    $licenses = License::factory()->count(40)->create();

    $selector = app(ReleaseSelector::class);
    $first = $licenses->map(fn (License $license): bool => $selector->for($license, '1.0.0') !== null);
    $again = $licenses->map(fn (License $license): bool => $selector->for($license, '1.0.0') !== null);

    expect($first->all())->toBe($again->all())
        ->and($first->filter()->count())->toBeGreaterThan(5)->toBeLessThan(35);

    $release->forceFill(['rollout_percent' => 100])->save();

    expect($licenses->every(fn (License $license): bool => $selector->for($license, '1.0.0') !== null))->toBeTrue();
});

it('rejects a rollout percentage outside 1 to 100', function (int $percent) {
    expect(fn () => $this->publisher->register('1.2.0', $this->buildPackage('1.2.0'), '1.2.0.zip', new ReleaseDraft(rolloutPercent: $percent)))
        ->toBeRejectedBecause('rollout_invalid');
})->with([0, 101, -5]);
