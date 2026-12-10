<?php

use App\Models\TranslationOverride;
use App\Models\User;
use App\Support\Lang\LangFiles;
use App\Support\Lang\OverrideStore;
use App\Support\Lang\OverrideValidator;
use App\Support\Lang\PlaceholderValidator;
use App\Support\Lang\TranslationCatalog;
use App\Support\Lang\TranslationEditor;
use Tests\Feature\Lang\LangFixture;

it('compares placeholders case-sensitively and ignores plain colons', function () {
    expect(PlaceholderValidator::tokens('Merhaba :name, saat 12:30 :Count'))->toBe([':Count', ':name'])
        ->and(PlaceholderValidator::matches('Hello :name', 'Hallo :name'))->toBeTrue()
        ->and(PlaceholderValidator::matches('Hello :name', 'Hallo :Name'))->toBeFalse()
        ->and(PlaceholderValidator::compare('A :a :b', 'B :a :c'))->toBe(['missing' => [':b'], 'unexpected' => [':c']]);
});

it('stores an override and removes it when the value is blank or equals the file value', function () {
    $user = User::factory()->owner()->create();
    $editor = app(TranslationEditor::class);
    $fileValue = trans('settings.general.title', [], 'de');

    $editor->save('settings', 'general.title', ['de' => 'Allgemeine Einstellungen X'], $user->id);

    expect(TranslationOverride::where(['locale' => 'de', 'group' => 'settings', 'key' => 'general.title'])->value('updated_by'))->toBe($user->id)
        ->and(__('settings.general.title', [], 'de'))->toBe('Allgemeine Einstellungen X');

    $editor->save('settings', 'general.title', ['de' => '   ']);
    expect(TranslationOverride::count())->toBe(0);

    $editor->save('settings', 'general.title', ['de' => 'Temp']);
    $editor->save('settings', 'general.title', ['de' => $fileValue]);
    expect(TranslationOverride::count())->toBe(0);
});

it('rejects placeholder mismatches, unknown keys and unsupported locales', function () {
    $editor = app(TranslationEditor::class);

    expect(fn () => $editor->save('dashboard', 'greeting', ['en' => 'Hello']))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $editor->save('dashboard', 'no_such_key', ['en' => 'Hello']))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $editor->save('dashboard', 'greeting', ['xx' => 'Hello :name']))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $editor->save('dashboard', 'greeting', ['en' => str_repeat('a', TranslationEditor::MAX_LENGTH + 1).' :name']))->toThrow(InvalidArgumentException::class)
        ->and(TranslationOverride::count())->toBe(0);
});

it('reverts every language of a key to the file value', function () {
    $editor = app(TranslationEditor::class);

    $editor->save('settings', 'general.title', ['en' => 'One', 'de' => 'Zwei']);
    $editor->revert('settings', 'general.title');

    expect(TranslationOverride::count())->toBe(0);
});

it('exports panel edits or every translation as JSON-ready arrays', function () {
    $editor = app(TranslationEditor::class);
    $catalog = app(TranslationCatalog::class);

    $editor->save('settings', 'general.title', ['en' => 'Site Preferences']);

    $overrides = $editor->export(true, $catalog);
    $all = $editor->export(false, $catalog);

    expect($overrides['en'])->toBe(['settings.general.title' => 'Site Preferences'])
        ->and($overrides['tr'])->toBe([])
        ->and($all['tr']['settings.general.title'])->toBe('Genel Ayarlar')
        ->and($all['en']['settings.general.title'])->toBe('Site Preferences');
});

it('builds catalog rows with status flags for every supported locale', function () {
    app(TranslationEditor::class)->save('settings', 'general.title', ['nl' => 'Instellingen X']);

    $row = app(TranslationCatalog::class)->find('settings', 'general.title');

    expect($row['full'])->toBe('settings.general.title')
        ->and($row['overridden_nl'])->toBeTrue()
        ->and($row['value_nl'])->toBe('Instellingen X')
        ->and($row['overridden_en'])->toBeFalse()
        ->and($row['missing_en'])->toBeFalse()
        ->and(app(TranslationCatalog::class)->missingCounts())->toHaveKeys(['en', 'de', 'fr', 'nl']);
});

it('rejects html in override values', function () {
    $editor = app(TranslationEditor::class);

    expect(fn () => $editor->save('settings', 'general.title', ['en' => 'Hi <b>there</b>']))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $editor->save('settings', 'general.title', ['en' => 'a > b']))->toThrow(InvalidArgumentException::class)
        ->and(TranslationOverride::count())->toBe(0);
});

it('requires the plural syntax to match the source', function () {
    $fixture = LangFixture::make(
        ['tr' => ['demo' => ['items' => '{0} Yok|{1} Bir kayıt|[2,*] :count kayıt', 'plain' => 'Düz']]],
    );
    try {
        $validator = new OverrideValidator(new LangFiles($fixture.'/lang'));

        expect($validator->error('demo', 'items', '{0} None|{1} One record|[2,*] :count records'))->toBeNull()
            ->and($validator->error('demo', 'items', 'None|One|:count records'))->not->toBeNull()
            ->and($validator->error('demo', 'items', '{0} None|{1} One record|[3,*] :count records'))->not->toBeNull()
            ->and($validator->error('demo', 'items', '{0} None|{1} One record'))->not->toBeNull()
            ->and($validator->error('demo', 'plain', 'Plain|extra'))->not->toBeNull()
            ->and($validator->error('demo', 'plain', 'Plain'))->toBeNull();
    } finally {
        LangFixture::cleanup($fixture);
    }
});

it('keeps security groups read-only in the editor, the store and the loader', function () {
    $editor = app(TranslationEditor::class);

    expect($editor->isEditable('auth'))->toBeFalse()
        ->and($editor->isEditable('validation'))->toBeFalse()
        ->and($editor->isEditable('passwords'))->toBeFalse()
        ->and($editor->isEditable('settings'))->toBeTrue()
        ->and(fn () => $editor->save('auth', 'failed', ['en' => 'Phish']))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $editor->revert('auth', 'failed'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => app(OverrideStore::class)->put('en', 'auth', 'failed', 'Phish'))->toThrow(InvalidArgumentException::class);

    // Veritabanına doğrudan yazılmış bir kayıt bile yüklenmez.
    TranslationOverride::create(['locale' => 'en', 'group' => 'auth', 'key' => 'failed', 'value' => 'Phish']);
    app(OverrideStore::class)->flush();

    expect(__('auth.failed', [], 'en'))->toBe('These credentials do not match our records.');
});

it('validates values inside OverrideStore::put() as well', function () {
    $store = app(OverrideStore::class);

    expect(fn () => $store->put('en', 'settings', 'general.title', '<script>alert(1)</script>'))->toThrow(InvalidArgumentException::class)
        ->and(TranslationOverride::count())->toBe(0);

    $store->put('en', 'settings', 'general.title', 'Site Preferences');

    expect(TranslationOverride::count())->toBe(1);
});
