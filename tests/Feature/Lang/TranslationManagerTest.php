<?php

use App\Filament\Pages\TranslationManager;
use App\Models\TranslationOverride;
use App\Models\User;
use App\Support\Lang\LangFiles;
use App\Support\Lang\TranslationEditor;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Tests\Feature\Lang\LangFixture;

beforeEach(function () {
    $this->actingAs(User::factory()->owner()->create());
});

afterEach(function () {
    if (isset($this->root)) {
        LangFixture::cleanup($this->root);
    }
});

/** Sayfayı kontrollü bir dil klasörüyle çalıştırır (eksik çeviri senaryoları için). */
function useFixtureLang(object $test): void
{
    config(['locales.source' => 'tr', 'locales.supported' => ['tr' => 'Türkçe', 'en' => 'English']]);

    $test->root = LangFixture::make([
        'tr' => ['demo' => ['hello' => 'Merhaba :name', 'bye' => 'Hoşça kal'], 'misc' => ['a' => 'A']],
        'en' => ['demo' => ['hello' => 'Hello :name', 'bye' => ''], 'misc' => ['a' => 'A']],
    ]);

    app()->instance(LangFiles::class, new LangFiles($test->root.'/lang'));
}

it('lists translations of the real language files', function () {
    Livewire::test(TranslationManager::class)
        ->assertSuccessful()
        ->searchTable('settings.general.title')
        ->assertCanSeeTableRecords(['settings|general.title'])
        ->assertTableColumnStateSet('value_tr', 'Genel Ayarlar', 'settings|general.title');
});

it('is only accessible to active administrators', function () {
    expect(TranslationManager::canAccess())->toBeTrue();

    $this->actingAs(User::factory()->owner()->create(['is_active' => false]));

    expect(TranslationManager::canAccess())->toBeFalse();
});

it('searches keys and values', function () {
    useFixtureLang($this);

    Livewire::test(TranslationManager::class)
        ->searchTable('Hoşça')
        ->assertCanSeeTableRecords(['demo|bye'])
        ->assertCanNotSeeTableRecords(['demo|hello', 'misc|a']);
});

it('filters missing translations per language and by file', function () {
    useFixtureLang($this);

    Livewire::test(TranslationManager::class)
        ->filterTable('missing_locale', 'en')
        ->assertCanSeeTableRecords(['demo|bye'])
        ->assertCanNotSeeTableRecords(['demo|hello', 'misc|a'])
        ->filterTable('missing_locale', null)
        ->filterTable('group', 'misc')
        ->assertCanSeeTableRecords(['misc|a'])
        ->assertCanNotSeeTableRecords(['demo|hello']);
});

it('shows missing counters per language', function () {
    useFixtureLang($this);

    Livewire::test(TranslationManager::class)->assertSeeHtml('<span lang="en">English</span>: 1');
});

it('saves an edited translation as an override without touching the files', function () {
    useFixtureLang($this);
    $before = file_get_contents($this->root.'/lang/en/demo.php');

    Livewire::test(TranslationManager::class)
        ->callTableAction('edit', 'demo|bye', ['value_tr' => 'Hoşça kal', 'value_en' => 'Goodbye'])
        ->assertHasNoTableActionErrors();

    expect(TranslationOverride::where(['locale' => 'en', 'group' => 'demo', 'key' => 'bye'])->value('value'))->toBe('Goodbye')
        ->and(file_get_contents($this->root.'/lang/en/demo.php'))->toBe($before);
});

it('rejects a translation with different placeholders', function () {
    useFixtureLang($this);

    Livewire::test(TranslationManager::class)
        ->callTableAction('edit', 'demo|hello', ['value_tr' => 'Merhaba :name', 'value_en' => 'Hello :user'])
        ->assertHasTableActionErrors(['value_en']);

    expect(TranslationOverride::count())->toBe(0);
});

it('reverts a key to its file values', function () {
    useFixtureLang($this);
    app(TranslationEditor::class)->save('demo', 'hello', ['en' => 'Hi :name']);

    Livewire::test(TranslationManager::class)
        ->assertTableActionVisible('revert', 'demo|hello')
        ->assertTableActionHidden('revert', 'demo|bye')
        ->callTableAction('revert', 'demo|hello');

    expect(TranslationOverride::count())->toBe(0);
});

it('downloads the export as JSON', function () {
    useFixtureLang($this);
    app(TranslationEditor::class)->save('demo', 'hello', ['en' => 'Hi :name']);

    Livewire::test(TranslationManager::class)
        ->callAction(TestAction::make('export')->table(), ['scope' => 'overrides'])
        ->assertFileDownloaded('translations.json', json_encode(['tr' => [], 'en' => ['demo.hello' => 'Hi :name']], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
});
