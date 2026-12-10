<?php

return [
    'currencies' => [
        'TRY' => 'Turkse lira',
        'USD' => 'Amerikaanse dollar',
        'EUR' => 'Euro',
    ],
    'periods' => [
        'monthly' => 'Maandelijks',
        'yearly' => 'Jaarlijks',
        'one_time' => 'Eenmalig',
    ],
    'plans' => [
        'model' => 'Pakket',
        'plural' => 'Pakketten',
    ],
    'modules' => [
        'model' => 'Module',
        'plural' => 'Modules',
    ],
    'fields' => [
        'name' => 'Naam',
        'description' => 'Beschrijving',
        'code' => 'Code',
        'key' => 'Sleutel',
        'is_active' => 'Actief',
        'is_featured' => 'Uitgelicht',
        'sort_order' => 'Volgorde',
        'modules' => 'Inbegrepen modules',
        'plans' => 'Inbegrepen in pakketten',
        'prices' => 'Prijzen',
        'prices_count' => 'Prijsregels',
        'currency' => 'Valuta',
        'period' => 'Periode',
        'amount' => 'Bedrag',
        'translations' => 'Vertalingen',
        'translations_hint' => 'De standaardtaal (:language) is verplicht; lege talen tonen de tekst in :language.',
        'price_row' => 'Prijsregel',
    ],
    'validation' => [
        'duplicate_price' => 'Er bestaat al een prijs voor deze valuta en periode.',
    ],
];
