<?php

return [
    'currencies' => [
        'TRY' => 'Türkische Lira',
        'USD' => 'US-Dollar',
        'EUR' => 'Euro',
    ],
    'periods' => [
        'monthly' => 'Monatlich',
        'yearly' => 'Jährlich',
        'one_time' => 'Einmalig',
    ],
    'plans' => [
        'model' => 'Tarif',
        'plural' => 'Tarife',
    ],
    'modules' => [
        'model' => 'Modul',
        'plural' => 'Module',
    ],
    'fields' => [
        'name' => 'Name',
        'description' => 'Beschreibung',
        'code' => 'Code',
        'key' => 'Schlüssel',
        'is_active' => 'Aktiv',
        'is_featured' => 'Hervorgehoben',
        'sort_order' => 'Reihenfolge',
        'modules' => 'Enthaltene Module',
        'plans' => 'Enthalten in Tarifen',
        'prices' => 'Preise',
        'prices_count' => 'Preiszeilen',
        'currency' => 'Währung',
        'period' => 'Zeitraum',
        'amount' => 'Betrag',
        'translations' => 'Übersetzungen',
        'translations_hint' => 'Die Standardsprache (:language) ist erforderlich; leere Sprachen zeigen den Text in :language.',
        'price_row' => 'Preiszeile',
    ],
    'validation' => [
        'duplicate_price' => 'Für diese Währung und diesen Zeitraum existiert bereits ein Preis.',
    ],
];
