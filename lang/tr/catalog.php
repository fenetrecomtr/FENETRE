<?php

return [
    'currencies' => [
        'TRY' => 'Türk Lirası',
        'USD' => 'ABD Doları',
        'EUR' => 'Euro',
    ],
    'periods' => [
        'monthly' => 'Aylık',
        'yearly' => 'Yıllık',
        'one_time' => 'Tek Seferlik',
    ],
    'plans' => [
        'model' => 'Plan',
        'plural' => 'Planlar',
    ],
    'modules' => [
        'model' => 'Modül',
        'plural' => 'Modüller',
    ],
    'fields' => [
        'name' => 'Ad',
        'description' => 'Açıklama',
        'code' => 'Kod',
        'key' => 'Anahtar',
        'is_active' => 'Aktif',
        'is_featured' => 'Öne Çıkan',
        'sort_order' => 'Sıra',
        'modules' => 'Dahil Modüller',
        'plans' => 'Dahil Olduğu Planlar',
        'prices' => 'Fiyatlar',
        'prices_count' => 'Fiyat Satırı',
        'currency' => 'Para Birimi',
        'period' => 'Dönem',
        'amount' => 'Tutar',
        'translations' => 'Çeviriler',
        'translations_hint' => 'Varsayılan dil (:language) zorunludur; boş bırakılan diller :language olarak gösterilir.',
        'price_row' => 'Fiyat Satırı',
    ],
    'validation' => [
        'duplicate_price' => 'Bu para birimi ve dönem için zaten bir fiyat var.',
    ],
];
