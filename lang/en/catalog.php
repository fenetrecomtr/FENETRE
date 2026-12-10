<?php

return [
    'currencies' => [
        'TRY' => 'Turkish Lira',
        'USD' => 'US Dollar',
        'EUR' => 'Euro',
    ],
    'periods' => [
        'monthly' => 'Monthly',
        'yearly' => 'Yearly',
        'one_time' => 'One-Time',
    ],
    'plans' => [
        'model' => 'Plan',
        'plural' => 'Plans',
    ],
    'modules' => [
        'model' => 'Module',
        'plural' => 'Modules',
    ],
    'fields' => [
        'name' => 'Name',
        'description' => 'Description',
        'code' => 'Code',
        'key' => 'Key',
        'is_active' => 'Active',
        'is_featured' => 'Featured',
        'sort_order' => 'Order',
        'modules' => 'Included Modules',
        'plans' => 'Included in Plans',
        'prices' => 'Prices',
        'prices_count' => 'Price Rows',
        'currency' => 'Currency',
        'period' => 'Period',
        'amount' => 'Amount',
        'translations' => 'Translations',
        'translations_hint' => 'The default language (:language) is required; empty languages fall back to :language.',
        'price_row' => 'Price Row',
    ],
    'validation' => [
        'duplicate_price' => 'A price already exists for this currency and period.',
    ],
];
