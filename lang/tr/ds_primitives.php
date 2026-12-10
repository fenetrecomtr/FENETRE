<?php

/*
| Temel bileşen metinleri (alan hatası, çip, avatar, ek dosya, dosya yükleme, karakter sayacı, fiyat, zorunlu alan notu, sayı artırıcı).
| Başlık ve düğme etiketleri tr ve en'de Başlık Büyük Harf kuralıyla yazılır; de, fr ve nl kendi yazım kuralındadır.
*/

return [
    'error_prefix' => 'Hata:',
    'chip_remove' => 'Kaldır: :label',
    'avatar_unknown' => 'Kullanıcı',
    'avatar_more' => ':count kişi daha',
    'error_summary_title' => 'Formda düzeltmeniz gereken alanlar var.',
    'captcha_load_error' => 'Güvenlik doğrulaması yüklenemedi. Bağlantınızı ve içerik engelleyicinizi kontrol edip sayfayı yenileyin.',
    'attachments' => 'Ekler',
    'attachment_remove' => 'Eki Kaldır: :name',
    'attachment_nth' => ':name (:position. dosya)',
    'attachment_status' => [
        'uploading' => 'Yükleniyor',
        'error' => 'Yüklenemedi',
    ],
    'upload' => [
        'uploading' => 'Yükleniyor: %:percent',
        'done' => 'Dosyalar yüklendi.',
        'failed' => 'Dosya yüklenemedi. Dosya türünü ve boyutunu kontrol edip tekrar deneyin.',
        'choose' => 'Dosya Seç',
        'choose_many' => 'Dosyaları Seç',
        'drop' => 'veya dosyaları buraya sürükleyin',
        'rejected' => 'Şu dosyalar kabul edilmedi (tür ya da sayı): :names',
        'progress' => 'Yükleme İlerlemesi',
    ],
    'characters' => [
        'truncated' => 'Metin sınıra sığması için kısaltıldı.',
        'limit' => 'En fazla :max karakter.',
        'remaining' => 'Kalan karakter: :count',
    ],
    'price_was' => 'Önceki fiyat:',
    'required_note' => '* ile işaretli alanlar zorunludur.',
    'stepper' => [
        'decrease' => 'Azalt',
        'increase' => 'Artır',
    ],
    'password' => [
        'show' => 'Parolayı Göster',
        'caps_lock' => 'Büyük harf kilidi açık.',
    ],
];
