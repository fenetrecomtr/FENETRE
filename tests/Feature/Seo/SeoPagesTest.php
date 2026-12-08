<?php

use App\Filament\Pages\ManageGeoFiles;
use App\Filament\Pages\ManageSeoSettings;
use App\Models\SeoTextFile;
use App\Models\User;
use App\Settings\SeoSettings;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->owner()->create());

    // Kritik alan ve dosya yazımı parola doğrulaması (sudo) ister; bu dosyadaki testler pencere açıkken çalışır.
    withSudo();
});

function fileId(string $path): int
{
    return SeoTextFile::where('path', $path)->value('id');
}

it('lets an active administrator open both pages and blocks inactive ones', function () {
    Livewire::test(ManageSeoSettings::class)->assertOk();
    Livewire::test(ManageGeoFiles::class)->assertOk();

    expect(ManageSeoSettings::canAccess())->toBeTrue();

    auth()->user()->forceFill(['is_active' => false])->saveQuietly();

    expect(ManageSeoSettings::canAccess())->toBeFalse()->and(ManageGeoFiles::canAccess())->toBeFalse();
});

it('saves and reloads the seo settings including the ai crawler matrix', function () {
    Livewire::test(ManageSeoSettings::class)
        ->fillForm([
            'title_separator' => '|',
            'theme_color' => '#112233',
            'twitter_site' => 'marka',
            'same_as' => ['https://example.com/profile'],
            'ai_crawlers' => ['GPTBot' => 'disallow'],
            'custom_ai_tokens' => ['AcmeBot'],
            'custom_ai_rule' => 'disallow',
            'default_description' => ['tr' => 'Açıklama'],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $settings = app(SeoSettings::class);

    expect($settings->title_separator)->toBe('|')
        ->and($settings->theme_color)->toBe('#112233')
        ->and($settings->ai_crawlers['GPTBot'])->toBe('disallow')
        ->and($settings->ai_crawlers['AcmeBot'])->toBe('disallow');

    $this->get('/robots.txt')->assertSee("User-agent: AcmeBot\nDisallow: /", false);

    Livewire::test(ManageSeoSettings::class)->assertFormSet(['custom_ai_tokens' => ['AcmeBot'], 'title_separator' => '|']);
});

it('rejects invalid seo settings values', function () {
    Livewire::test(ManageSeoSettings::class)
        ->fillForm(['theme_color' => 'red', 'same_as' => ['not-a-url'], 'security_encryption' => 'nope'])
        ->call('save')
        ->assertHasFormErrors(['theme_color', 'same_as.0', 'security_encryption']);
});

it('edits a file, creates a version, previews and publishes it', function () {
    $id = fileId('robots.txt');

    Livewire::test(ManageGeoFiles::class)
        ->fillForm(['file_id' => $id, 'mode' => 'generated_plus_manual', 'is_enabled' => true, 'content_before' => '# merhaba'])
        ->call('save')
        ->assertHasNoFormErrors();

    $file = SeoTextFile::find($id);

    expect($file->version)->toBe(2)
        ->and($file->versions()->count())->toBe(2)
        ->and($file->content_before)->toBe('# merhaba');

    $this->get('/robots.txt')->assertSee('# merhaba', false);
});

it('restores an earlier version as a new version from the panel', function () {
    $file = SeoTextFile::where('path', 'humans.txt')->first();
    $file->update(['content_before' => 'ilk']);
    $file->update(['content_before' => 'ikinci']);
    $first = $file->versions()->where('version', 2)->first();

    Livewire::test(ManageGeoFiles::class)
        ->fillForm(['file_id' => $file->id, 'restore_version' => $first->id])
        ->callAction(TestAction::make('restore')->schemaComponent('restore-actions'))
        ->assertNotified();

    expect($file->refresh()->content_before)->toBe('ilk')->and($file->version)->toBe(4)->and($file->versions()->count())->toBe(4);
});

it('resets a file to its default state from the panel', function () {
    $file = SeoTextFile::where('path', 'robots.txt')->first();
    $file->update(['content_before' => '# özel', 'mode' => 'manual']);

    Livewire::test(ManageGeoFiles::class)
        ->fillForm(['file_id' => $file->id])
        ->callAction(TestAction::make('resetDefault')->schemaComponent('reset-actions'));

    expect($file->refresh()->content_before)->toBeNull()->and($file->mode->value)->toBe('generated_plus_manual');
});

it('keeps the full history when content is rewritten', function () {
    $file = SeoTextFile::where('path', 'humans.txt')->first();
    $file->update(['content_before' => 'ilk']);
    $file->update(['content_before' => 'ikinci']);

    $file->versionNote = 'geri yükleme';
    $file->update(['content_before' => $file->versions()->where('version', 2)->value('content_before')]);

    expect($file->refresh()->version)->toBe(4)
        ->and($file->versions()->count())->toBe(4)
        ->and($file->versions()->first()->note)->toBe('geri yükleme')
        ->and($file->content_before)->toBe('ilk');
});

it('prunes versions beyond the retention limit', function () {
    config(['seo.versions_keep' => 3]);
    $file = SeoTextFile::where('path', 'humans.txt')->first();

    foreach (range(1, 6) as $i) {
        $file->update(['content_before' => "v{$i}"]);
    }

    expect($file->versions()->count())->toBe(3)->and($file->versions()->first()->version)->toBe(7);
});

it('does not enable security.txt without Contact and Expires', function () {
    Livewire::test(ManageGeoFiles::class)
        ->fillForm(['file_id' => fileId('.well-known/security.txt'), 'mode' => 'generated', 'is_enabled' => true])
        ->call('save');

    expect(SeoTextFile::where('key', 'security')->first()->is_enabled)->toBeFalse();
    $this->get('/.well-known/security.txt')->assertNotFound();
});

it('rejects an invalid ads.txt body', function () {
    Livewire::test(ManageGeoFiles::class)
        ->fillForm(['file_id' => fileId('ads.txt'), 'mode' => 'manual', 'is_enabled' => true, 'content_before' => 'bozuk satir'])
        ->call('save');

    expect(SeoTextFile::where('key', 'ads')->first()->is_enabled)->toBeFalse();
});

it('creates and removes custom files but never deletes the fixed ones', function () {
    Livewire::test(ManageGeoFiles::class)
        ->callAction('createCustom', ['path' => 'brand.txt'])
        ->assertHasNoActionErrors();

    expect(SeoTextFile::where('path', 'brand.txt')->exists())->toBeTrue();

    Livewire::test(ManageGeoFiles::class)
        ->fillForm(['file_id' => fileId('robots.txt')])
        ->assertActionHidden('deleteCustom');

    Livewire::test(ManageGeoFiles::class)
        ->fillForm(['file_id' => fileId('brand.txt')])
        ->callAction('deleteCustom');

    expect(SeoTextFile::where('path', 'brand.txt')->exists())->toBeFalse();
});

it('rejects reserved and unsafe custom paths', function () {
    Livewire::test(ManageGeoFiles::class)
        ->callAction('createCustom', ['path' => 'robots.txt'])
        ->assertHasActionErrors(['path']);

    Livewire::test(ManageGeoFiles::class)
        ->callAction('createCustom', ['path' => '../x.txt'])
        ->assertHasActionErrors(['path']);
});

it('adds a language variant that is served and linked from llms.txt', function () {
    Livewire::test(ManageGeoFiles::class)
        ->fillForm(['file_id' => fileId('llms.txt')])
        ->callAction('addLocale', ['locale' => 'en']);

    $this->get('/llms/en.txt')->assertOk();
    $this->get('/llms.txt')->assertSee('## Languages', false)->assertSee('/llms/en.txt', false);
});
