<?php

use App\Enums\Licensing\ReleaseStatus;
use App\Enums\Licensing\SigningKeyStatus;
use App\Models\LicenseRelease;
use App\Models\LicenseSigningKey;
use Tests\Feature\Licensing\Update\UpdateScenario;

uses(UpdateScenario::class);

beforeEach(fn () => $this->bootScenario());
afterEach(fn () => $this->shutdownScenario());

it('generates the first signing key with a 0400 private file and prints only the public key', function () {
    LicenseSigningKey::query()->delete();
    unlink($this->keysDirectory.'/test-active.pem');

    $this->artisan('licensing:keys:generate', ['--kid' => 'first-key', '--bits' => 2048])
        ->expectsOutputToContain('BEGIN PUBLIC KEY')
        ->doesntExpectOutputToContain('PRIVATE KEY')
        ->assertSuccessful();

    expect(decoct(fileperms($this->keysDirectory.'/first-key.pem') & 0777))->toBe('400')
        ->and(LicenseSigningKey::query()->where('kid', 'first-key')->value('status'))->toBe(SigningKeyStatus::Active);
});

it('refuses to generate a second active key and to write inside the project', function () {
    $this->artisan('licensing:keys:generate', ['--kid' => 'second', '--bits' => 2048])->assertFailed();

    LicenseSigningKey::query()->delete();
    config(['licensing.signing.keys_directory' => storage_path('app/keys')]);

    $this->artisan('licensing:keys:generate', ['--kid' => 'inside', '--bits' => 2048])->assertFailed();
    expect(is_dir(storage_path('app/keys')))->toBeFalse();
});

it('runs a full rotation through the commands', function () {
    $this->artisan('licensing:keys:rotate', ['--kid' => 'next-key', '--bits' => 2048, '--min-client-version' => '2.0.0'])
        ->expectsOutputToContain('BEGIN PUBLIC KEY')
        ->doesntExpectOutputToContain('PRIVATE KEY')
        ->assertSuccessful();

    expect(LicenseSigningKey::query()->where('kid', 'next-key')->value('status'))->toBe(SigningKeyStatus::Next);

    $this->artisan('licensing:keys:rotate', ['--complete' => true])->assertFailed();
    $this->artisan('licensing:keys:rotate', ['--complete' => true, '--force' => true])->assertSuccessful();
    $this->artisan('licensing:keys:status')->expectsOutputToContain('next-key')->assertSuccessful();

    expect(LicenseSigningKey::query()->where('kid', 'next-key')->value('status'))->toBe(SigningKeyStatus::Active)
        ->and(LicenseSigningKey::query()->where('kid', 'test-active')->value('status'))->toBe(SigningKeyStatus::Retired);

    $this->artisan('licensing:keys:retire', ['kid' => 'test-active'])->assertFailed();
    $this->artisan('licensing:keys:retire', ['kid' => 'next-key'])->assertFailed();
    $this->artisan('licensing:keys:retire', ['kid' => 'missing'])->assertFailed();
});

it('requires a client version to stage a next key', function () {
    $this->artisan('licensing:keys:rotate', ['--kid' => 'next-key', '--bits' => 2048])->assertFailed();

    expect(LicenseSigningKey::query()->where('kid', 'next-key')->exists())->toBeFalse();
});

it('imports, publishes and withdraws a release from the command line', function () {
    $package = $this->buildPackage('1.4.0', name: 'product-1.4.0.zip');
    $changelog = $this->packageDirectory.'/changelog.json';
    file_put_contents($changelog, json_encode(['tr' => 'Yeni', 'en' => 'New']));

    $this->artisan('licensing:releases:import', ['version' => '1.4.0', 'file' => $package, '--channel' => 'beta', '--min-from' => '1.3.0', '--changelog' => $changelog])
        ->assertSuccessful();

    $release = LicenseRelease::query()->where('version', '1.4.0')->firstOrFail();
    expect($release->status)->toBe(ReleaseStatus::Draft)->and($release->package_path)->toBe('1.4.0/product-1.4.0.zip');

    $this->artisan('licensing:releases:publish', ['version' => '1.4.0'])->assertSuccessful();
    expect($release->fresh()->status)->toBe(ReleaseStatus::Published);

    $this->artisan('licensing:releases:withdraw', ['version' => '1.4.0'])->assertFailed();
    $this->artisan('licensing:releases:withdraw', ['version' => '1.4.0', '--reason' => 'rollback'])->assertSuccessful();
    expect($release->fresh()->status)->toBe(ReleaseStatus::Withdrawn);
});

it('imports and publishes in one step and reports rejected packages', function () {
    $this->artisan('licensing:releases:import', ['version' => '1.5.0', 'file' => $this->buildPackage('1.5.0'), '--publish' => true])->assertSuccessful();
    expect(LicenseRelease::query()->where('version', '1.5.0')->value('status'))->toBe(ReleaseStatus::Published);

    $this->artisan('licensing:releases:import', ['version' => '1.6.0', 'file' => $this->buildPackage('1.5.9')])->assertFailed();
    expect(LicenseRelease::query()->where('version', '1.6.0')->value('status'))->toBe(ReleaseStatus::Failed);
});

it('rejects invalid import input', function () {
    $package = $this->buildPackage('1.7.0');

    $this->artisan('licensing:releases:import', ['version' => '1.7.0', 'file' => $package, '--channel' => 'nightly'])->assertFailed();
    $this->artisan('licensing:releases:import', ['version' => 'x', 'file' => $package])->assertFailed();
    $this->artisan('licensing:releases:import', ['version' => '1.7.0', 'file' => $package, '--changelog' => $this->packageDirectory.'/missing.json'])->assertFailed();
    $this->artisan('licensing:releases:publish', ['version' => '9.9.9'])->assertFailed();
    $this->artisan('licensing:releases:withdraw', ['version' => '9.9.9', '--reason' => 'x'])->assertFailed();
});
