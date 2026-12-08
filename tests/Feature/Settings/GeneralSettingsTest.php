<?php

use App\Filament\Pages\ManageGeneralSettings;
use App\Models\User;
use App\Settings\GeneralSettings;
use Livewire\Livewire;

/** Geçerli bir form durumu; testler yalnızca değiştirdikleri alanı ezer. */
function validGeneralState(array $overrides = []): array
{
    return array_merge([
        'brand_name' => 'Marka',
        'site_name' => 'Site',
        'site_url' => 'https://example.com/',
        'phone' => '+905000000000',
        'whatsapp' => '+905000000000',
        'support_email' => 'info@example.com',
        'default_locale' => 'tr',
    ], $overrides);
}

beforeEach(fn () => $this->actingAs(User::factory()->owner()->create()));

it('ships the initial installation defaults', function () {
    $settings = app(GeneralSettings::class);

    expect($settings->brand_name)->toBe('FENETRE')
        ->and($settings->site_name)->toBe('FENETRE')
        ->and($settings->site_url)->toBe('https://www.fenetre.com.tr/')
        ->and($settings->phone)->toBe('+905403363873')
        ->and($settings->whatsapp)->toBe('+905403363873')
        ->and($settings->support_email)->toBe('info@fenetre.com.tr')
        ->and($settings->address)->toBe('Cumhuriyet, 2233. Sk. No:4/A 41400 Gebze/Kocaeli')
        ->and(array_column($settings->working_hours, 'day'))->toBe(GeneralSettings::WEEK_DAYS);

    $hours = collect($settings->working_hours)->keyBy('day');

    expect($hours['monday'])->toMatchArray(['is_open' => true, 'opens_at' => '08:00', 'closes_at' => '18:00'])
        ->and($hours['friday'])->toMatchArray(['opens_at' => '08:00', 'closes_at' => '18:00'])
        ->and($hours['saturday'])->toMatchArray(['opens_at' => '10:00', 'closes_at' => '18:00'])
        ->and($hours['sunday'])->toMatchArray(['opens_at' => '10:00', 'closes_at' => '15:00']);
});

it('loads the defaults into the form and saves edits, normalising phone numbers to E.164', function () {
    Livewire::test(ManageGeneralSettings::class)
        ->assertFormSet(['brand_name' => 'FENETRE', 'phone' => '+905403363873'])
        ->fillForm(['phone' => '+90 (540) 111-2233', 'address' => 'Yeni Adres', 'brand_name' => 'Yeni Marka'])
        ->call('save')
        ->assertHasNoFormErrors();

    $settings = app(GeneralSettings::class);

    expect($settings->phone)->toBe('+905401112233')
        ->and($settings->brand_name)->toBe('Yeni Marka')
        ->and($settings->address)->toBe('Yeni Adres')
        ->and($settings->working_hours)->toHaveCount(7);
});

it('rejects malformed contact details', function (array $state, array $errorFields) {
    Livewire::test(ManageGeneralSettings::class)
        ->fillForm(validGeneralState($state))
        ->call('save')
        ->assertHasFormErrors($errorFields);
})->with([
    'phone without country code' => [['phone' => '05403363873'], ['phone']],
    'phone with letters' => [['whatsapp' => '+90abc'], ['whatsapp']],
    'bad email' => [['support_email' => 'bozuk'], ['support_email']],
    'bad url' => [['site_url' => 'not a url'], ['site_url']],
    'missing brand' => [['brand_name' => ''], ['brand_name']],
]);

it('validates working hours', function (array $row, string $field) {
    $component = Livewire::test(ManageGeneralSettings::class);
    $hours = $component->get('data.working_hours');
    $key = array_key_first($hours);

    $component
        ->set("data.working_hours.{$key}", array_merge($hours[$key], $row))
        ->call('save')
        ->assertHasFormErrors(["working_hours.{$key}.{$field}"]);
})->with([
    'closing before opening' => [['opens_at' => '18:00', 'closes_at' => '08:00'], 'closes_at'],
    'closing equals opening' => [['opens_at' => '09:00', 'closes_at' => '09:00'], 'closes_at'],
    'bad time format' => [['opens_at' => '25:00'], 'opens_at'],
    'time without minutes' => [['closes_at' => '18'], 'closes_at'],
]);

it('allows closed days without times', function () {
    $component = Livewire::test(ManageGeneralSettings::class);
    $hours = $component->get('data.working_hours');
    $key = array_key_last($hours);

    $component
        ->set("data.working_hours.{$key}", ['day' => 'sunday', 'is_open' => false, 'opens_at' => null, 'closes_at' => null])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(collect(app(GeneralSettings::class)->working_hours)->firstWhere('day', 'sunday')['is_open'])->toBeFalse();
});

it('keeps the five language files in sync', function () {
    $flatten = fn (string $locale): array => array_keys(Arr::dot(require lang_path("{$locale}/settings.php")));
    $reference = $flatten('tr');

    foreach (['en', 'de', 'fr', 'nl'] as $locale) {
        expect($flatten($locale))->toEqualCanonicalizing($reference, "lang/{$locale}/settings.php");
    }

    foreach (GeneralSettings::WEEK_DAYS as $day) {
        expect($reference)->toContain("days.{$day}");
    }
});
