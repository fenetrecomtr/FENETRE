<?php

use App\Enums\Licensing\ReleaseStatus;
use App\Models\LicenseRelease;
use App\Services\Licensing\KeyRotation\TrustedKeySet;
use App\Services\Licensing\Release\ReleaseAttributes;
use App\Services\Licensing\Release\ReleaseChannel;
use App\Services\Licensing\Release\ReleaseDraft;
use App\Services\Licensing\Release\ReleaseException;
use App\Services\Licensing\Release\ReleasePackageSigner;
use App\Services\Licensing\Release\ReleasePublisher;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\ExpectationFailedException;
use Tests\Feature\Licensing\Release\Support\BuildsPackages;
use Tests\Feature\Licensing\Support\InteractsWithLicenseServer;

uses(InteractsWithLicenseServer::class, BuildsPackages::class);

/** Closure'ın `ReleaseException` ile ve beklenen neden koduyla reddedildiğini doğrular. */
expect()->extend('toRejectWith', function (string $reason) {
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
    $this->publisher = app(ReleasePublisher::class);
});
afterEach(function () {
    $this->shutdownPackages();
    $this->shutdownLicenseServer();
});

it('registers a package as a draft with its sha256, size, channel and five-language changelog', function () {
    $path = $this->buildPackage('1.1.0');
    $draft = new ReleaseDraft(ReleaseChannel::Beta, '1.0.0', 'internal note', [
        'tr' => 'Yeni sürüm', 'en' => 'New release', 'de' => 'Neue Version', 'fr' => 'Nouvelle version', 'nl' => 'Nieuwe versie',
    ]);

    $release = $this->publisher->register('1.1.0', $path, '1.1.0.zip', $draft)->fresh();

    expect($release->status)->toBe(ReleaseStatus::Draft)
        ->and($release->sha256)->toBe(hash_file('sha256', $path))
        ->and($release->package_size)->toBe(filesize($path))
        ->and($release->package_path)->toBe('1.1.0/1.1.0.zip')
        ->and($release->min_from_version)->toBe('1.0.0')
        ->and(ReleaseAttributes::channel($release))->toBe(ReleaseChannel::Beta)
        ->and(ReleaseAttributes::changelog($release))->toHaveCount(5)
        ->and(ReleaseAttributes::changelogFor($release, 'de'))->toBe('Neue Version')
        ->and(ReleaseAttributes::changelogFor($release, 'xx'))->toBe('Yeni sürüm')
        ->and($release->inspection['entry_count'])->toBe(2)
        ->and(Storage::disk('releases')->exists('1.1.0/1.1.0.zip'))->toBeTrue();
});

it('keeps the original, safe file name and falls back for unsafe names', function () {
    $path = $this->buildPackage('1.1.0');

    $kept = $this->publisher->register('1.1.0', $path, 'product-1.1.0-build7.zip');
    $fallback = $this->publisher->register('1.2.0', $this->buildPackage('1.2.0'), '../weird name.zip');

    expect($kept->package_path)->toBe('1.1.0/product-1.1.0-build7.zip')
        ->and($fallback->package_path)->toBe('1.2.0/1.2.0.zip');
});

it('marks a rejected package as failed and does not keep the file', function () {
    $release = $this->publisher->register('1.1.0', $this->buildPackage('1.0.9'), '1.1.0.zip');

    expect($release->status)->toBe(ReleaseStatus::Failed)
        ->and($release->failure_reason)->toBe('version_mismatch')
        ->and($release->package_path)->toBeNull()
        ->and(Storage::disk('releases')->allFiles())->toBe([]);
});

it('replaces a draft or failed upload of the same version', function () {
    $this->publisher->register('1.1.0', $this->buildPackage('1.0.9'), '1.1.0.zip');
    $second = $this->publisher->register('1.1.0', $this->buildPackage('1.1.0'), '1.1.0.zip');

    expect(LicenseRelease::query()->count())->toBe(1)->and($second->status)->toBe(ReleaseStatus::Draft);
});

it('validates version, minimum jump-from version, notes and changelog languages', function (string $version, ReleaseDraft $draft, string $reason) {
    expect(fn () => $this->publisher->register($version, $this->buildPackage('1.1.0'), null, $draft))
        ->toRejectWith($reason);
})->with([
    'bad version' => ['v1.1', new ReleaseDraft, 'version_invalid'],
    'min from not lower' => ['1.1.0', new ReleaseDraft(minFromVersion: '1.1.0'), 'min_from_invalid'],
    'min from malformed' => ['1.1.0', new ReleaseDraft(minFromVersion: 'abc'), 'min_from_invalid'],
    'unknown language' => ['1.1.0', new ReleaseDraft(changelog: ['xx' => 'text']), 'changelog_locale'],
    'long notes' => ['1.1.0', new ReleaseDraft(releaseNotes: str_repeat('a', 2001)), 'notes_too_long'],
]);

it('reports a missing source file', function () {
    expect(fn () => $this->publisher->register('1.1.0', $this->packageDirectory.'/missing.zip', null))
        ->toRejectWith('file_missing');
});

it('publishes a draft with a verifiable detached signature', function () {
    $release = $this->publisher->register('1.1.0', $this->buildPackage('1.1.0'), '1.1.0.zip');

    $this->publisher->publish($release);
    $release->refresh();

    $message = ReleasePackageSigner::message('1.1.0', $release->sha256);

    expect($release->status)->toBe(ReleaseStatus::Published)
        ->and($release->published_at)->not->toBeNull()
        ->and(ReleaseAttributes::signatureKid($release))->toBe($this->signingKey->kid)
        ->and(openssl_verify($message, base64_decode(ReleaseAttributes::signature($release)), $this->signingKey->public_key_pem, OPENSSL_ALGO_SHA256))->toBe(1)
        ->and(app(TrustedKeySet::class)->verify($message, ReleaseAttributes::signature($release)))->not->toBeNull()
        ->and(app(ReleasePackageSigner::class)->verify($release))->toBeTrue();
});

it('refuses to publish when the package changed on disk, is missing, or no signing key exists', function () {
    $release = $this->publisher->register('1.1.0', $this->buildPackage('1.1.0'), '1.1.0.zip');

    file_put_contents(Storage::disk('releases')->path($release->package_path), 'tampered');
    expect(fn () => $this->publisher->publish($release))->toRejectWith('hash_changed');

    Storage::disk('releases')->delete($release->package_path);
    expect(fn () => $this->publisher->publish($release))->toRejectWith('package_missing');

    $other = $this->publisher->register('1.2.0', $this->buildPackage('1.2.0'), '1.2.0.zip');
    unlink($this->keysDirectory.'/test-active.pem');
    expect(fn () => $this->publisher->publish($other))->toRejectWith('signing_unavailable')
        ->and($other->fresh()->status)->toBe(ReleaseStatus::Draft);
});

it('does not allow publishing twice or re-registering a published version', function () {
    $release = $this->publisher->register('1.1.0', $this->buildPackage('1.1.0'), '1.1.0.zip');
    $this->publisher->publish($release);

    expect(fn () => $this->publisher->publish($release))->toRejectWith('not_draft')
        ->and(fn () => $this->publisher->register('1.1.0', $this->buildPackage('1.1.0'), null))->toRejectWith('version_taken');
});

it('withdraws a published release with a required reason', function () {
    $release = $this->publisher->register('1.1.0', $this->buildPackage('1.1.0'), '1.1.0.zip');

    expect(fn () => $this->publisher->withdraw($release, 'x'))->toRejectWith('not_published');

    $this->publisher->publish($release);

    expect(fn () => $this->publisher->withdraw($release, '  '))->toRejectWith('reason_invalid');

    $this->publisher->withdraw($release, 'Regression found');

    expect($release->fresh()->status)->toBe(ReleaseStatus::Withdrawn)
        ->and($release->fresh()->withdrawn_reason)->toBe('Regression found')
        ->and($release->fresh()->withdrawn_at)->not->toBeNull();
});

it('discards only drafts and failed releases and removes their file', function () {
    $draft = $this->publisher->register('1.1.0', $this->buildPackage('1.1.0'), '1.1.0.zip');
    $this->publisher->discard($draft);

    $published = $this->publisher->register('1.2.0', $this->buildPackage('1.2.0'), '1.2.0.zip');
    $this->publisher->publish($published);

    expect(Storage::disk('releases')->exists('1.1.0/1.1.0.zip'))->toBeFalse()
        ->and(LicenseRelease::query()->where('version', '1.1.0')->exists())->toBeFalse()
        ->and(fn () => $this->publisher->discard($published))->toRejectWith('not_discardable');
});

it('cannot change the version or package of a published release', function () {
    $release = $this->publisher->register('1.1.0', $this->buildPackage('1.1.0'), '1.1.0.zip');
    $this->publisher->publish($release);

    expect(fn () => $release->fresh()->forceFill(['sha256' => str_repeat('a', 64)])->save())->toThrow(LogicException::class);
});
