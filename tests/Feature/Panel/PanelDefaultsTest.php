<?php

use App\Filament\Pages\ManageGeneralSettings;
use App\Filament\Pages\ManageGeoFiles;
use App\Filament\Pages\TranslationManager;
use App\Models\User;
use App\Support\Lang\Locales;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Livewire\Livewire;

beforeEach(fn () => $this->actingAs(User::factory()->owner()->create()));

// Doğrulama iletisindeki alan adı etiketin kendisidir; ilk harf küçültülmez ("marka Adı" olmaz).
it('names the field in validation messages exactly like its label', function (string $locale) {
    app()->setLocale($locale);

    $label = __('settings.general.site_name');

    $component = Livewire::test(ManageGeneralSettings::class)
        ->fillForm(['site_name' => ''])
        ->call('save')
        ->assertHasFormErrors(['site_name' => 'required']);

    $message = collect($component->errors()->get('data.site_name'))->first();

    expect($message)->toContain($label);
})->with(['tr', 'en', 'de', 'fr', 'nl']);

// Tarayıcının yerel "bu alanı doldurun" balonu yerine sunucu iletileri gösterilir.
it('renders panel forms with browser validation switched off', function () {
    $html = $this->get('/admin/manage-general-settings')->assertOk()->getContent();

    expect($html)->toMatch('/<form[^>]*novalidate/');
});

// Önizleme alanı etiketsiz görünse de ekran okuyucu etiketi uygulama dilindedir.
it('translates the hidden label of the geo file preview', function (string $locale) {
    app()->setLocale($locale);

    Livewire::test(ManageGeoFiles::class)->assertSeeHtml(e(__('seo.files.sections.preview')))->assertDontSee('>Preview<', false);
})->with(['tr', 'en', 'de', 'fr', 'nl']);

// Büyük harfe çeviren rozet/başlık stillerinde dil adları kendi dillerinin kuralıyla büyür (Türkçe arayüzde "ENGLISH").
it('marks language names with their own language', function () {
    expect(Locales::markedName('en')->toHtml())->toBe('<span lang="en">English</span>')
        ->and(Locales::markedSentence('translations.stats.complete', 'fr', ['count' => 0])->toHtml())->toContain('<span lang="fr">Français</span>');
});

it('escapes the translated text around a marked language name', function () {
    $html = Locales::markedSentence('translations.stats.missing', 'tr', ['count' => '<b>1</b>'])->toHtml();

    expect($html)->toContain('<span lang="tr">Türkçe</span>')->not->toContain('<b>1</b>');
});

it('renders the translation manager badges and headers with language markup', function () {
    $html = Livewire::test(TranslationManager::class)->html();

    foreach (Locales::codes() as $locale) {
        expect($html)->toContain('<span lang="'.$locale.'">'.e(Locales::name($locale)).'</span>');
    }
});

// Tarih gösterimi uygulama diline uyar; tanımsız dil ISO biçimine düşer.
it('formats dates per application locale', function () {
    expect(Locales::dateFormat('tr'))->toBe('d.m.Y')
        ->and(Locales::dateFormat('en'))->toBe('m/d/Y')
        ->and(Locales::dateTimeFormat('de'))->toBe('d.m.Y H:i')
        ->and(Locales::dateFormat('xx'))->toBe('Y-m-d');

    app()->setLocale('fr');
    expect(Locales::dateFormat())->toBe('d/m/Y');
});

it('keeps tag input text in its original case', function () {
    expect(file_get_contents(resource_path('css/filament/admin/theme.css')))->toMatch('/\.fi-fo-tags-input \.fi-badge\s*\{\s*text-transform:\s*none;/');
});

// Tarih seçici tarayıcı yerel girdisi yerine uygulama diline uygun biçimle çalışır (DatePicker ve DateTimePicker).
it('shows picker dates in the application locale format', function (string $locale, string $date, string $dateTime) {
    app()->setLocale($locale);

    $picker = DatePicker::make('d');
    $dateTimePicker = DateTimePicker::make('dt');

    expect($picker->isNative())->toBeFalse()
        ->and($picker->getDisplayFormat())->toBe($date)
        ->and($dateTimePicker->isNative())->toBeFalse()
        ->and($dateTimePicker->seconds(false)->getDisplayFormat())->toBe($dateTime)
        ->and($dateTimePicker->seconds()->getDisplayFormat())->toBe($dateTime.':s');
})->with([
    'tr' => ['tr', 'd.m.Y', 'd.m.Y H:i'],
    'en' => ['en', 'm/d/Y', 'm/d/Y H:i'],
    'nl' => ['nl', 'd-m-Y', 'd-m-Y H:i'],
]);
