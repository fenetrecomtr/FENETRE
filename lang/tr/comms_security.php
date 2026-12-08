<?php

/*
| İletişim ve API güvenlik metinleri: ayar doğrulamaları, tercih sayfası, test gönderimi, özetler ve sürücü uyarıları.
*/

return [

    'destination_denied' => 'Sunucu, port, kullanıcı veya şifreleme değişikliği için sır yönetimi izni gerekir; bu alanlar kaydedilmedi.',
    'private_host' => 'Sunucu adı iç ağa (yerel adres, özel IP aralığı) işaret edemez.',
    'preferences' => [
        'title' => 'E-posta Tercihleri',
        'intro' => ':brand tarafından size gönderilen isteğe bağlı iletileri buradan yönetebilirsiniz.',
        'saved' => 'Tercihleriniz kaydedildi.',
        'save' => 'Kaydet',
        'mandatory' => 'Güvenlik, hesap ve faturalama iletileri hizmetin işleyişi için gereklidir ve kapatılamaz.',
        'descriptions' => [
            'product' => 'Yeni sürümler ve ürün duyuruları.',
            'marketing' => 'Kampanya ve tanıtım iletileri (yalnızca onay verirseniz).',
        ],
    ],
    'test_sms' => [
        'not_allowed' => 'Test SMS’i yalnız yapılandırmada izinli test numaralarına gönderilebilir (COMMS_SMS_TEST_NUMBERS).',
    ],

];
