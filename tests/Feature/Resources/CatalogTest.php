<?php

use App\Enums\Currency;
use App\Filament\Resources\Modules\Pages\CreateModule;
use App\Filament\Resources\Plans\Pages\CreatePlan;
use App\Filament\Resources\Plans\Pages\EditPlan;
use App\Filament\Resources\Plans\RelationManagers\PricesRelationManager;
use App\Models\Module;
use App\Models\Plan;
use App\Models\User;
use App\Support\Money;
use Database\Seeders\CatalogSampleSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\QueryException;
use Livewire\Livewire;

beforeEach(fn () => $this->actingAs(User::factory()->owner()->create()));

function translations(string $tr, array $extra = []): array
{
    return ['tr' => $tr] + $extra;
}

it('creates a plan with five-language names and keeps them after a reload', function () {
    $names = ['tr' => 'Başlangıç', 'en' => 'Starter', 'de' => 'Einstieg', 'fr' => 'Démarrage', 'nl' => 'Start'];

    Livewire::test(CreatePlan::class)
        ->fillForm(['name' => $names, 'code' => 'starter', 'sort_order' => 1])
        ->call('create')
        ->assertHasNoFormErrors();

    $plan = Plan::where('code', 'starter')->sole();
    expect($plan->getTranslations('name'))->toEqual($names);

    Livewire::test(EditPlan::class, ['record' => $plan->public_id])
        ->assertFormSet(['name' => $names, 'code' => 'starter']);
});

it('requires the default-language name and a unique code', function () {
    Plan::create(['code' => 'taken', 'name' => ['tr' => 'Dolu']]);

    Livewire::test(CreatePlan::class)
        ->fillForm(['name' => ['tr' => '', 'en' => 'Only English'], 'code' => 'taken'])
        ->call('create')
        ->assertHasFormErrors(['name.tr' => 'required', 'code' => 'unique']);
});

it('falls back to the default language when a translation is missing', function () {
    $plan = Plan::create(['code' => 'p', 'name' => ['tr' => 'Sadece Türkçe', 'en' => '']]);

    expect($plan->getTranslations('name'))->toBe(['tr' => 'Sadece Türkçe'])
        ->and($plan->getTranslation('name', 'de'))->toBe('Sadece Türkçe');
});

it('creates a module and links it to plans', function () {
    $plan = Plan::create(['code' => 'biz', 'name' => ['tr' => 'İşletme']]);

    Livewire::test(CreateModule::class)
        ->fillForm(['name' => ['tr' => 'Muhasebe'], 'key' => 'accounting', 'plans' => [$plan->id]])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Module::where('key', 'accounting')->sole()->plans)->toHaveCount(1);
});

it('stores prices as exact decimals in three currencies and three periods', function () {
    $plan = Plan::create(['code' => 'p', 'name' => ['tr' => 'P']]);

    Livewire::test(PricesRelationManager::class, ['ownerRecord' => $plan, 'pageClass' => EditPlan::class])
        ->callAction(TestAction::make('create')->table(), ['currency' => 'TRY', 'billing_period' => 'monthly', 'amount' => '1234.5'])
        ->assertHasNoActionErrors();

    $price = $plan->prices()->sole();
    Livewire::test(PricesRelationManager::class, ['ownerRecord' => $plan, 'pageClass' => EditPlan::class])
        ->assertCanSeeTableRecords([$price]);
    expect($price->getRawOriginal('amount'))->toBe('1234.5000')
        ->and($price->amount)->toBe('1234.5000')
        ->and($price->currency)->toBe(Currency::TRY);

    $plan->prices()->create(['currency' => 'USD', 'billing_period' => 'yearly', 'amount' => '0.1']);
    $plan->prices()->create(['currency' => 'EUR', 'billing_period' => 'one_time', 'amount' => '0.2']);
    expect(bcadd($plan->prices()->where('currency', 'USD')->value('amount'), $plan->prices()->where('currency', 'EUR')->value('amount'), 4))->toBe('0.3000');
});

it('rejects duplicate, negative and over-precise prices', function () {
    $plan = Plan::create(['code' => 'p', 'name' => ['tr' => 'P']]);
    $plan->prices()->create(['currency' => 'EUR', 'billing_period' => 'monthly', 'amount' => '10']);

    $manager = fn () => Livewire::test(PricesRelationManager::class, ['ownerRecord' => $plan, 'pageClass' => EditPlan::class]);

    $manager()->callAction(TestAction::make('create')->table(), ['currency' => 'EUR', 'billing_period' => 'monthly', 'amount' => '5'])
        ->assertHasActionErrors(['billing_period']);
    $manager()->callAction(TestAction::make('create')->table(), ['currency' => 'USD', 'billing_period' => 'monthly', 'amount' => '-1'])
        ->assertHasActionErrors(['amount']);
    $manager()->callAction(TestAction::make('create')->table(), ['currency' => 'USD', 'billing_period' => 'monthly', 'amount' => '1.23456'])
        ->assertHasActionErrors(['amount']);

    expect($plan->prices()->count())->toBe(1);
});

it('enforces price uniqueness in the database as well', function () {
    $plan = Plan::create(['code' => 'p', 'name' => ['tr' => 'P']]);
    $plan->prices()->create(['currency' => 'EUR', 'billing_period' => 'monthly', 'amount' => '10']);

    expect(fn () => $plan->prices()->create(['currency' => 'EUR', 'billing_period' => 'monthly', 'amount' => '11']))
        ->toThrow(QueryException::class);
});

it('formats money by currency and locale', function (string $currency, string $locale, string $expected) {
    expect((new Money('1234.5', $currency))->format($locale))->toContain($expected);
})->with([
    ['TRY', 'tr', '1.234,50'],
    ['USD', 'en', '$1,234.50'],
    ['EUR', 'de', '1.234,50'],
    ['EUR', 'nl', '1.234,50'],
]);

it('seeds the sample catalog only in the local environment and without duplicates', function () {
    $this->app['env'] = 'production';
    $this->seed(CatalogSampleSeeder::class);
    expect(Plan::count())->toBe(0);

    $this->app['env'] = 'local';
    $this->seed(CatalogSampleSeeder::class);
    $this->seed(CatalogSampleSeeder::class);

    expect(Plan::count())->toBe(3)->and(Module::count())->toBe(6)
        ->and(Plan::first()->prices()->count())->toBe(6);
});
