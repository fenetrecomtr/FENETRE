<?php

use App\Enums\Billing\Concerns\HasLangLabel;

/** Faturalama enum'larının her durumu, her desteklenen dilde gerçek bir etikete sahiptir. */
function billingEnums(): array
{
    $enums = [];

    foreach (glob(app_path('Enums/Billing/*.php')) as $file) {
        $class = 'App\\Enums\\Billing\\'.basename($file, '.php');

        if (enum_exists($class) && in_array(HasLangLabel::class, class_uses($class), true)) {
            $enums[basename($file, '.php')] = $class;
        }
    }

    return $enums;
}

it('has a translated label for every case in every locale', function (string $locale) {
    app()->setLocale($locale);

    foreach (billingEnums() as $name => $class) {
        foreach ($class::cases() as $case) {
            $label = $case->getLabel();

            expect($label)->not->toStartWith('billing.enums.', "{$name}::{$case->name} için {$locale} etiketi yok")
                ->and($label)->not->toBe('');
        }
    }
})->with(['tr', 'en', 'de', 'fr', 'nl']);

it('discovers every enum of the billing domain', function () {
    expect(billingEnums())->toHaveCount(count(glob(app_path('Enums/Billing/*.php'))));
});

it('keeps enum values unique, lowercase snake case', function () {
    foreach (billingEnums() as $class) {
        $values = array_map(fn ($case) => $case->value, $class::cases());

        expect($values)->toBe(array_values(array_unique($values)));

        foreach ($values as $value) {
            expect($value)->toMatch('/^[a-z][a-z0-9_.]*$/');
        }
    }
});
