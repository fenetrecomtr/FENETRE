<?php

use App\Enums\Licensing\ReleaseStatus;
use App\Filament\Resources\Licensing\LicenseReleases\Pages\ListLicenseReleases;
use App\Models\User;
use App\Services\Licensing\Release\ReleaseDraft;
use App\Services\Licensing\Release\ReleasePackageInspector;
use App\Services\Licensing\Release\ReleasePublisher;
use App\Services\Licensing\SigningKeyManager;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\Feature\Licensing\Release\Support\BuildsPackages;

uses(BuildsPackages::class);

beforeEach(function () {
    $this->bootPackages();
    $this->keysDirectory = sys_get_temp_dir().'/license-hardening-keys-'.bin2hex(random_bytes(4));
    config(['licensing.signing.keys_directory' => $this->keysDirectory, 'licensing.signing.bits' => 2048]);
});

afterEach(function () {
    $this->shutdownPackages();
    File::deleteDirectory($this->keysDirectory);
});

it('rejects delete-list paths that dodge the protected paths through dot segments, empty segments or letter case', function (string $path) {
    $package = $this->buildPackage('1.1.0', ['update-manifest.json' => json_encode(['delete' => [$path]])]);

    $codes = array_column(app(ReleasePackageInspector::class)->inspect($package, '1.1.0')->errors, 'code');

    expect($codes)->not->toBeEmpty()->and(array_intersect($codes, ['manifest_invalid', 'manifest_protected']))->not->toBeEmpty();
})->with(['./storage/app', 'storage//app', 'Storage/app', '.ENV', 'app/./Old.php', 'Bootstrap/Cache/x', 'PUBLIC']);

it('still accepts a plain directory delete with a trailing slash', function () {
    $package = $this->buildPackage('1.1.0', ['update-manifest.json' => json_encode(['delete' => ['resources/views/legacy/']])]);

    expect(app(ReleasePackageInspector::class)->inspect($package, '1.1.0')->passed())->toBeTrue();
});

/** Yükleyen kullanıcı oturumdayken taslak sürüm kaydeder. */
function uploadedDraft(User $uploader, string $package): mixed
{
    test()->actingAs($uploader);

    return app(ReleasePublisher::class)->register('1.2.0', $package, '1.2.0.zip', new ReleaseDraft);
}

it('blocks self approval once another authorized user exists, even for the owner', function () {
    app(SigningKeyManager::class)->generate('hardening', 2048);
    $owner = User::factory()->owner()->create();
    User::factory()->admin()->create();
    $release = uploadedDraft($owner, $this->buildPackage('1.2.0'));

    expect($owner->can('publish', $release))->toBeTrue(); // Sahip politikayı aşar; kural eylemde uygulanır.

    Livewire::test(ListLicenseReleases::class)
        ->callAction(TestAction::make('publish')->table($release), ['sudo_password' => 'password'])
        ->assertNotified(__('license_releases.errors.self_approval'));

    expect($release->refresh()->status)->toBe(ReleaseStatus::Draft);
});

it('lets the uploader publish when no other authorized user exists', function () {
    app(SigningKeyManager::class)->generate('hardening', 2048);
    $admin = User::factory()->admin()->create();
    User::factory()->viewer()->create();
    $release = uploadedDraft($admin, $this->buildPackage('1.2.0'));

    expect($admin->can('publish', $release))->toBeTrue();

    Livewire::test(ListLicenseReleases::class)
        ->callAction(TestAction::make('publish')->table($release), ['sudo_password' => 'password']);

    expect($release->refresh()->status)->toBe(ReleaseStatus::Published);
});

it('lets a second authorized user publish what the uploader may not', function () {
    app(SigningKeyManager::class)->generate('hardening', 2048);
    $uploader = User::factory()->admin()->create();
    $approver = User::factory()->admin()->create();
    $release = uploadedDraft($uploader, $this->buildPackage('1.2.0'));

    expect($uploader->can('publish', $release))->toBeFalse()
        ->and($approver->can('publish', $release))->toBeTrue();

    test()->actingAs($approver);
    Livewire::test(ListLicenseReleases::class)
        ->callAction(TestAction::make('publish')->table($release), ['sudo_password' => 'password']);

    expect($release->refresh()->status)->toBe(ReleaseStatus::Published);
});
