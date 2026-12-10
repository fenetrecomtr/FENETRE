<?php

return [
    'model' => 'Müşteri',
    'plural' => 'Müşteriler',
    'types' => [
        'individual' => 'Kişi',
        'organization' => 'Kuruluş',
    ],
    'statuses' => [
        'active' => 'Aktif',
        'passive' => 'Pasif',
    ],
    'steps' => [
        'identity' => 'Tür ve Kimlik',
        'contact' => 'İletişim',
        'address' => 'Adres ve Notlar',
    ],
    'fields' => [
        'type' => 'Tür',
        'name' => 'Ad / Görünen Ad',
        'legal_name' => 'Resmi Unvan',
        'tax_office' => 'Vergi Dairesi',
        'tax_number' => 'Vergi Numarası',
        'email' => 'E-posta',
        'phone' => 'Telefon',
        'website' => 'Web Sitesi',
        'locale' => 'Tercih Edilen Dil',
        'country' => 'Ülke',
        'city' => 'Şehir',
        'address' => 'Adres',
        'notes' => 'Notlar',
        'status' => 'Durum',
        'public_id' => 'Kimlik',
        'installations' => 'Kurulumlar',
        'created_at' => 'Oluşturulma',
    ],
    'contacts' => [
        'title' => 'İletişim Kişileri',
        'name' => 'Ad Soyad',
        'job_title' => 'Unvan',
        'is_primary' => 'Birincil Kişi',
        'receives_billing' => 'Fatura Alıcısı',
        'singular' => 'İletişim Kişisi',
    ],
    'installations' => [
        'title' => 'Kurulumlar',
        'label' => 'Etiket',
        'domain' => 'Alan Adı',
        'singular' => 'Kurulum',
    ],
];
