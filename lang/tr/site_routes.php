<?php

/*
| Genel site: yol dizini komut çıktısı ve panel eylemi (Site Ayarları → Adresleri Yeniden Oluştur).
*/

return [
    'actions' => [
        'rebuild' => 'Adresleri Yeniden Oluştur',
        'rebuild_heading' => 'Site Adresleri Yeniden Oluşturulsun mu?',
        'rebuild_description' => 'Tüm sayfa, yazı ve profil adresleri güncel adres kuralına göre yeniden hesaplanır. Değişen eski adresler kalıcı yönlendirme (301) ile yeni adrese gider; içerik değişmez.',
        'rebuild_failed' => 'Adresler yeniden oluşturulamadı: :message',
    ],
    'commands' => [
        'routes_rebuilt' => 'Yol dizini yeniden kuruldu: :count güncel yol.',
    ],
];
