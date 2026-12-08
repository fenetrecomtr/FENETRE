<?php

return [
    'currencies' => [
        'TRY' => 'Livre turque',
        'USD' => 'Dollar américain',
        'EUR' => 'Euro',
    ],
    'periods' => [
        'monthly' => 'Mensuel',
        'yearly' => 'Annuel',
        'one_time' => 'Unique',
    ],
    'plans' => [
        'model' => 'Forfait',
        'plural' => 'Forfaits',
    ],
    'modules' => [
        'model' => 'Module',
        'plural' => 'Modules',
    ],
    'fields' => [
        'name' => 'Nom',
        'description' => 'Description',
        'code' => 'Code',
        'key' => 'Clé',
        'is_active' => 'Actif',
        'is_featured' => 'Mis en avant',
        'sort_order' => 'Ordre',
        'modules' => 'Modules inclus',
        'plans' => 'Inclus dans les forfaits',
        'prices' => 'Prix',
        'prices_count' => 'Lignes de prix',
        'currency' => 'Devise',
        'period' => 'Période',
        'amount' => 'Montant',
        'translations' => 'Traductions',
        'translations_hint' => 'Le turc est obligatoire ; les langues vides affichent le texte turc.',
        'price_row' => 'Ligne de prix',
    ],
    'validation' => [
        'duplicate_price' => 'Un prix existe déjà pour cette devise et cette période.',
    ],
];
