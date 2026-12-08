<?php

/*
| Genel sitenin sistem yüzeyleri: hata sayfalarındaki toparlama alanı (arama, ana bölümler, eylemler) ve çevrimdışı sayfa.
| Hata başlıkları/iletileri `ops_errors`, e-posta metinleri `site_ops.mail` dosyasındadır.
*/

return [
    'errors' => [
        'status_label' => 'Hata Kodu',
        'home' => 'Ana Sayfaya Dön',
        'retry' => 'Yeniden Dene',
        'search_title' => 'Sitede Ara',
        'search_label' => 'Arama Terimi',
        'search_placeholder' => 'Ne aramıştınız?',
        'search_submit' => 'Ara',
        'sections_title' => 'Ana Bölümler',
        'sections_hint' => 'Aradığınıza şu bölümlerden ulaşabilirsiniz.',
    ],
    'offline' => [
        'title' => 'Bağlantı Yok',
        'body' => 'İnternet bağlantınız yok gibi görünüyor. Bağlantı geri geldiğinde bu sayfa kendiliğinden yenilenir; isterseniz şimdi yeniden deneyebilirsiniz.',
        'retry' => 'Yeniden Dene',
    ],
];
