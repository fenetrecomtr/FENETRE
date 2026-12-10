<?php

use App\Enums\Licensing\ReleaseStatus;
use App\Filament\Resources\Licensing\LicenseReleases\LicenseReleaseResource;
use App\Filament\Resources\Licensing\LicenseReleases\Pages\CreateLicenseRelease;
use App\Filament\Resources\Licensing\LicenseReleases\Pages\EditLicenseRelease;
use App\Filament\Resources\Licensing\LicenseReleases\Pages\ListLicenseReleases;
use App\Filament\Resources\Licensing\LicenseReleases\Pages\ViewLicenseRelease;
use App\Models\LicenseRelease;
use App\Models\LicenseSigningKey;
use App\Models\User;
use App\Services\Licensing\Release\ReleaseAttributes;
use App\Services\Licensing\Release\ReleaseChannel;
use App\Services\Licensing\Release\ReleaseDraft;
use App\Services\Licensing\Release\ReleasePublisher;
use App\Services\Licensing\SigningKeyManager;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Feature\Licensing\Release\Support\BuildsPackages;

uses(BuildsPackages::class);

beforeEach(function () {
    $this->bootPackages();
    $this->keysDirectory = sys_get_temp_dir().'/license-panel-keys-'.bin2hex(random_bytes(4));
    config(['licensing.signing.keys_directory' => $this->keysDirectory, 'licensing.signing.bits' => 2048]);
});

afterEach(function () {
    $this->shutdownPackages();
    File::deleteDirectory($this->keysDirectory);
});

/** Gerçek bir imza anahtarı üretir; yayımlama için gereklidir. */
function activeSigningKey(): LicenseSigningKey
{
    return app(SigningKeyManager::class)->generate('panel-test', 2048);
}

function draftRelease(string $packagePath, string $version = '1.2.0'): LicenseRelease
{
    return app(ReleasePublisher::class)->register($version, $packagePath, $version.'.zip', new ReleaseDraft);
}

it('opens per role according to the permission map', function (string $role, bool $canView, bool $canCreate) {
    test()->actingAs(User::factory()->{$role}()->create());

    expect(LicenseReleaseResource::canViewAny())->toBe($canView)
        ->and(LicenseReleaseResource::canCreate())->toBe($canCreate);
})->with([
    'owner' => ['owner', true, true],
    'admin' => ['admin', true, true],
    'editor' => ['editor', false, false],
    'support' => ['support', true, false],
    'viewer' => ['viewer', true, false],
]);

it('uploads a package and stores it as a draft with a five-language changelog', function () {
    test()->actingAs(User::factory()->admin()->create());
    $path = $this->buildPackage('1.3.0');
    $upload = UploadedFile::fake()->createWithContent('app-1.3.0.zip', file_get_contents($path));

    Livewire::test(CreateLicenseRelease::class)
        ->fillForm([
            'version' => '1.3.0',
            'channel' => 'beta',
            'release_notes' => 'dahili not',
            'package' => $upload,
            'changelog' => ['tr' => 'Yeni sürüm', 'en' => 'New release', 'de' => 'Neue Version', 'fr' => 'Nouvelle version', 'nl' => 'Nieuwe versie'],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $release = LicenseRelease::query()->sole();
    expect($release->status)->toBe(ReleaseStatus::Draft)
        ->and($release->sha256)->toHaveLength(64)
        ->and(ReleaseAttributes::channel($release))->toBe(ReleaseChannel::Beta)
        ->and(ReleaseAttributes::changelog($release))->toHaveCount(5)
        ->and(ReleaseAttributes::changelog($release)['de'])->toBe('Neue Version')
        ->and(Storage::disk('releases')->exists($release->package_path))->toBeTrue();
});

it('reports a rejected package with the translated reason and creates no release', function () {
    test()->actingAs(User::factory()->admin()->create());
    $upload = UploadedFile::fake()->createWithContent('bad.zip', 'not a zip');

    Livewire::test(CreateLicenseRelease::class)
        ->fillForm(['version' => '1.3.1', 'channel' => 'stable', 'package' => $upload])
        ->call('create')
        ->assertNotified(__('license_panel.created_release.failed'));

    // Reddedilen paket yayımlanabilir bir taslak değil, Failed durumlu tek kayıt bırakır.
    expect(LicenseRelease::query()->where('status', ReleaseStatus::Draft)->count())->toBe(0)
        ->and(LicenseRelease::query()->sole()->status)->toBe(ReleaseStatus::Failed);
});

it('validates the version format and requires a package', function () {
    test()->actingAs(User::factory()->admin()->create());

    Livewire::test(CreateLicenseRelease::class)
        ->fillForm(['version' => 'v1', 'min_from_version' => 'x'])
        ->call('create')
        ->assertHasFormErrors(['version', 'min_from_version', 'package']);
});

it('edits only the non-package fields of a draft', function () {
    test()->actingAs(User::factory()->admin()->create());
    $release = draftRelease($this->buildPackage('1.2.0'));

    Livewire::test(EditLicenseRelease::class, ['record' => $release->getRouteKey()])
        ->assertFormSet(['version' => '1.2.0'])
        ->fillForm(['channel' => 'beta', 'release_notes' => 'güncel', 'changelog' => ['tr' => 'Notlar']])
        ->call('save')
        ->assertHasNoFormErrors();

    $release->refresh();
    expect($release->version)->toBe('1.2.0')
        ->and(ReleaseAttributes::channel($release))->toBe(ReleaseChannel::Beta)
        ->and(ReleaseAttributes::changelog($release))->toBe(['tr' => 'Notlar']);
});

it('does not allow editing a published release', function () {
    $admin = User::factory()->admin()->create();
    test()->actingAs($admin);
    $release = LicenseRelease::factory()->published()->create(['version' => '9.9.9']);

    expect($admin->can('update', $release))->toBeFalse()
        ->and($admin->can('delete', $release))->toBeFalse();
});

it('publishes a draft after the password check and signs it', function () {
    test()->actingAs(User::factory()->admin()->create());
    activeSigningKey();
    $release = draftRelease($this->buildPackage('1.2.0'));

    Livewire::test(ListLicenseReleases::class)
        ->callAction(TestAction::make('publish')->table($release), ['sudo_password' => 'yanlis'])
        ->assertNotified(__('security.sudo.failed'));

    expect($release->refresh()->status)->toBe(ReleaseStatus::Draft);

    Livewire::test(ListLicenseReleases::class)
        ->callAction(TestAction::make('publish')->table($release), ['sudo_password' => 'password'])
        ->assertNotified(__('license_panel.actions.publish.done'));

    $release->refresh();
    expect($release->status)->toBe(ReleaseStatus::Published)
        ->and(ReleaseAttributes::signature($release))->not->toBeNull();
});

it('reports a missing signing key instead of publishing', function () {
    test()->actingAs(User::factory()->admin()->create());
    $release = draftRelease($this->buildPackage('1.2.0'));

    Livewire::test(ListLicenseReleases::class)
        ->callAction(TestAction::make('publish')->table($release), ['sudo_password' => 'password'])
        ->assertNotified(__('license_releases.errors.signing_unavailable'));

    expect($release->refresh()->status)->toBe(ReleaseStatus::Draft);
});

it('withdraws a published release with a mandatory reason', function () {
    test()->actingAs(User::factory()->admin()->create());
    activeSigningKey();
    $release = app(ReleasePublisher::class)->publish(draftRelease($this->buildPackage('1.2.0')));

    Livewire::test(ViewLicenseRelease::class, ['record' => $release->getRouteKey()])
        ->callAction('withdraw', ['withdrawn_reason' => '', 'sudo_password' => 'password'])
        ->assertHasActionErrors(['withdrawn_reason' => 'required']);

    Livewire::test(ViewLicenseRelease::class, ['record' => $release->getRouteKey()])
        ->callAction('withdraw', ['withdrawn_reason' => 'hatalı paket', 'sudo_password' => 'password'])
        ->assertNotified(__('license_panel.actions.withdraw.done'));

    expect($release->refresh()->status)->toBe(ReleaseStatus::Withdrawn)
        ->and($release->withdrawn_reason)->toBe('hatalı paket');
});

it('discards a draft together with its package file', function () {
    test()->actingAs(User::factory()->admin()->create());
    $release = draftRelease($this->buildPackage('1.2.0'));
    $path = $release->package_path;

    Livewire::test(ListLicenseReleases::class)
        ->callAction(TestAction::make('discard')->table($release));

    expect(Storage::disk('releases')->exists($path))->toBeFalse()
        ->and(LicenseRelease::query()->count())->toBe(0);
});

it('hides publish and discard from roles without the critical permissions', function () {
    test()->actingAs(User::factory()->support()->create());
    $release = draftRelease($this->buildPackage('1.2.0'));

    Livewire::test(ListLicenseReleases::class)
        ->assertActionHidden(TestAction::make('publish')->table($release))
        ->assertActionHidden(TestAction::make('discard')->table($release));
});

it('hides withdraw on a published release from roles without the critical permissions', function () {
    activeSigningKey();
    $release = app(ReleasePublisher::class)->publish(draftRelease($this->buildPackage('1.2.0')));

    test()->actingAs(User::factory()->support()->create());

    Livewire::test(ViewLicenseRelease::class, ['record' => $release->getRouteKey()])->assertActionHidden('withdraw');
});

it('renders the detail page with inspection and per-language changelog', function () {
    test()->actingAs(User::factory()->viewer()->create());
    $release = app(ReleasePublisher::class)->register('1.2.0', $this->buildPackage('1.2.0'), '1.2.0.zip', new ReleaseDraft(
        changelog: ['tr' => 'Yeni sürüm notu', 'en' => 'New release note', 'de' => 'Neue Versionsnotiz', 'fr' => 'Nouvelle note de version', 'nl' => 'Nieuwe versienotitie'],
    ));

    Livewire::test(ViewLicenseRelease::class, ['record' => $release->getRouteKey()])
        ->assertSee($release->sha256)
        ->assertSee('Yeni sürüm notu')
        ->assertSee('New release note')
        ->assertSee('Neue Versionsnotiz')
        ->assertSee('Nouvelle note de version')
        ->assertSee('Nieuwe versienotitie');
});
