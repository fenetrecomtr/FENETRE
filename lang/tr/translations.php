<?php

return [
    'title' => 'Çeviri Yönetimi',
    'heading' => 'Çeviri Yönetimi',
    'columns' => [
        'group' => 'Dosya',
        'key' => 'Anahtar',
    ],
    'status' => [
        'missing' => 'Eksik',
        'overridden' => 'Düzenlendi',
    ],
    'stats' => [
        'missing' => ':locale: :count eksik',
        'complete' => ':locale: tamam',
    ],
    'filters' => [
        'group' => 'Dosya',
        'missing_locale' => 'Eksik Çeviri Dili',
        'any_missing' => 'Herhangi Bir Dilde Eksik',
        'overridden' => 'Yalnızca Düzenlenenler',
    ],
    'actions' => [
        'edit' => 'Düzenle',
        'edit_heading' => 'Çeviriyi Düzenle',
        'revert' => 'Dosya Değerine Dön',
        'revert_heading' => 'Dosya değerine dönülsün mü?',
        'revert_description' => 'Bu anahtar için panelden girilen tüm dil değerleri silinir; dil dosyasındaki değerler geçerli olur.',
        'export' => 'Dışa Aktar',
        'export_scope' => 'Kapsam',
        'export_overrides' => 'Yalnızca Panelden Düzenlenenler',
        'export_all' => 'Tüm Çeviriler',
    ],
    'form' => [
        'key' => 'Anahtar',
        'file_value' => 'Dosya değeri: :value',
        'hint' => 'Boş bırakmak veya dosya değerini yazmak dosya değerine döner. Yer tutucular (örn. :name) aynen korunmalıdır.',
    ],
    'notifications' => [
        'saved' => 'Çeviri kaydedildi.',
        'reverted' => 'Dosya değerine dönüldü.',
    ],
    'validation' => [
        'placeholders' => 'Yer tutucular kaynak metinle aynı olmalıdır. Beklenen: :expected',
        'too_long' => 'Çeviri en fazla :max karakter olabilir.',
        'readonly_group' => 'Bu çeviri grubu (:group) güvenlik metinleri içerir; panelden değiştirilemez.',
        'no_html' => 'Çeviri düz metin olmalıdır; "<" ve ">" karakterleri kullanılamaz.',
        'critical_group' => 'Bu çeviri grubu (:group) e-posta, onay ve yetki metinleri gibi kritik içerik taşır; yalnızca kritik çeviri yetkisi olan kullanıcılar değiştirebilir.',
        'no_links' => 'Çeviri bağlantı içeremez; kaynak metinde olmayan bağlantılar (adres, “[metin](adres)”, mailto:) kabul edilmez.',
        'plural' => 'Çoğul yapısı kaynak metinle aynı olmalıdır (“|” ayırıcıları ve {n} / [n,m] seçicileri). Beklenen: :expected',
    ],
];
