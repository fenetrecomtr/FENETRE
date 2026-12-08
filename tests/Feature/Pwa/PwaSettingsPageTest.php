<?php

use App\Filament\Pages\ManagePwaSettings;
use App\Models\PwaAsset;
use App\Models\User;
use App\Settings\PwaSettings;
use App\Support\Pwa\BuildFingerprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->owner()->create());

    // Kritik alan ve dosya yazımı parola doğrulaması (sudo) ister; bu dosyadaki testler pencere açıkken çalışır.
    withSudo();
});

/** Geçerli form durumu; testler yalnızca değiştirdikleri alanı ezer. */
function validPwaState(array $overrides = []): array
{
    return array_merge([
        'admin_enabled' => true,
        'site_enabled' => true,
        'display' => 'standalone',
        'theme_color' => '#000000',
        'theme_color_dark' => '#09090b',
        'background_color' => '#ffffff',
        'tv_mode' => 'auto',
        'categories' => ['business'],
        'shortcuts' => ['dashboard', 'customers'],
    ], $overrides);
}

it('loads the defaults and saves edits', function () {
    Livewire::test(ManagePwaSettings::class)
        ->assertFormSet(['display' => 'standalone', 'theme_color' => '#000000'])
        ->fillForm(validPwaState(['short_name' => 'Panel', 'theme_color' => '#112233', 'shortcuts' => ['plans']]))
        ->call('save')
        ->assertHasNoFormErrors();

    $settings = app(PwaSettings::class);

    expect($settings->short_name)->toBe('Panel')
        ->and($settings->theme_color)->toBe('#112233')
        ->and($settings->shortcuts)->toBe(['plans']);

    // Kayıt sonrası manifest güncel değerleri yansıtır.
    expect($this->get(route('pwa.admin.manifest'))->json('theme_color'))->toBe('#112233');
});

it('validates colors, package name, fingerprints and limits', function (array $state, array $errorFields) {
    Livewire::test(ManagePwaSettings::class)
        ->fillForm(validPwaState($state))
        ->call('save')
        ->assertHasFormErrors($errorFields);
})->with([
    'bad color' => [['theme_color' => 'red'], ['theme_color']],
    'short name too long' => [['short_name' => 'This name is too long'], ['short_name']],
    'bad package' => [['twa_package_name' => 'Not A Package'], ['twa_package_name']],
    'bad fingerprint' => [['twa_sha256_fingerprints' => ['AA:BB']], ['twa_sha256_fingerprints.0']],
    'too many shortcuts' => [['shortcuts' => ['dashboard', 'customers', 'plans', 'modules', 'settings']], ['shortcuts']],
    'unknown shortcut' => [['shortcuts' => ['nope']], ['shortcuts.0']],
    'bad display' => [['display' => 'fullscreen'], ['display']],
]);

it('uppercases fingerprints on save', function () {
    $fingerprint = implode(':', array_fill(0, 32, 'ab'));

    Livewire::test(ManagePwaSettings::class)
        ->fillForm(validPwaState(['twa_package_name' => 'tld.company.app', 'twa_sha256_fingerprints' => [$fingerprint]]))
        ->call('save')
        ->assertHasNoFormErrors();

    expect(app(PwaSettings::class)->twa_sha256_fingerprints)->toBe([strtoupper($fingerprint)]);
});

it('rejects inactive users', function () {
    $this->actingAs(User::factory()->owner()->create(['is_active' => false]));

    $this->get(ManagePwaSettings::getUrl())->assertForbidden();
});

it('renders the health report and the regenerate action', function () {
    Livewire::test(ManagePwaSettings::class)
        ->assertSee(__('pwa.health.checks.https'))
        ->callAction('regenerate')
        ->assertNotified(__('pwa.actions.regenerated'));
});

it('stores the uploaded logo with its original file name and refreshes the icon version', function () {
    Storage::fake('public');

    $before = app(BuildFingerprint::class)->iconVersion();

    Livewire::test(ManagePwaSettings::class)
        ->fillForm(validPwaState(['icon_source' => UploadedFile::fake()->image('logo.png', 600, 600)]))
        ->call('save')
        ->assertHasNoFormErrors();

    $media = PwaAsset::instance()->getFirstMedia(PwaAsset::COLLECTION_ICON);

    expect($media)->not->toBeNull()
        ->and($media->file_name)->toBe('logo.png')
        ->and(app(BuildFingerprint::class)->iconVersion())->not->toBe($before);
});

it('stores panel uploaded screenshots on the public disk so the manifest can link to them', function () {
    Livewire::test(ManagePwaSettings::class)
        ->fillForm(validPwaState(['screenshots' => [UploadedFile::fake()->image('overview.png', 1280, 720)]]))
        ->call('save')
        ->assertHasNoFormErrors();

    $media = PwaAsset::instance()->getFirstMedia(PwaAsset::COLLECTION_SCREENSHOTS);

    expect($media?->disk)->toBe('public');

    Storage::disk('public')->assertExists($media->getPathRelativeToRoot());

    expect($this->get(route('pwa.site.manifest'))->json('screenshots.0.src'))->toBe(parse_url($media->getUrl(), PHP_URL_PATH));
});
