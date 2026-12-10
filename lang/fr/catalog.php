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
        'model' => 'Offre',
        'plural' => 'Offres',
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
        'plans' => 'Inclus dans les offres',
        'prices' => 'Prix',
        'prices_count' => 'Lignes de prix',
        'currency' => 'Devise',
        'period' => 'Période',
        'amount' => 'Montant',
        'translations' => 'Traductions',
        'translations_hint' => 'La langue par défaut (:language) est obligatoire ; les langues vides affichent le texte en :language.',
        'price_row' => 'Ligne de prix',
    ],
    'validation' => [
        'duplicate_price' => 'Un prix existe déjà pour cette devise et cette période.',
    ],
];
