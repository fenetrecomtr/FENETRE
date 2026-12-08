<?php

/*
| Site araması: sonuç sayfası ve arama formu metinleri, arama durumu, tür etiketleri, dizin komutu çıktısı ve llms.txt bölüm başlıkları.
*/

return [
    'status' => '{0} Sonuç yok|{1} 1 sonuç|[2,*] :count sonuç',
    'types' => [
        'page' => 'Sayfalar',
        'post' => 'Yazılar',
        'catalog' => 'Modüller ve Planlar',
        'faq' => 'Sık Sorulan Sorular',
    ],
    'form' => [
        'label' => 'Sitede Ara',
        'placeholder' => 'Sayfa, yazı, modül veya soru ara…',
        'submit' => 'Ara',
    ],
    // Komut paletinin boş sorguda gösterdiği hedeflerin grup başlığı (hedefler panel menüsünden gelir).
    'suggestions' => 'Önerilen Sayfalar',
    'filters' => [
        'label' => 'Sonuç Türleri',
        'all' => 'Tümü',
    ],
    'results' => [
        'show_all' => 'Tümünü Göster (:count)',
        'pagination' => 'Arama Sonuçları Sayfaları',
    ],
    'idle' => [
        'title' => 'Ne Aramak İstersiniz?',
        'description' => 'Sayfalarda, yazılarda, modüllerde, planlarda ve sık sorulan sorularda arama yapabilirsiniz.',
    ],
    'too_short' => [
        'title' => 'Arama Çok Kısa',
        'description' => 'Arama yapmak için en az :min karakter yazın.',
    ],
    'empty' => [
        'title' => 'Sonuç Bulunamadı',
        'description' => 'Aramanızla eşleşen bir içerik yok. Yazımı denetleyin ya da daha genel sözcüklerle yeniden deneyin. Aşağıdaki sayfalara da göz atabilirsiniz.',
    ],
    'console' => [
        'done' => 'Arama dizini yeniden kuruldu: :count belge.',
        'failed' => 'Arama dizini kurulamadı: :reason',
    ],
    // llms.txt bölüm başlıkları (site içeriği kaynakları).
    'llms' => [
        'pages' => 'Sayfalar',
        'posts' => 'Blog',
        'faq' => 'Sık Sorulan Sorular',
    ],
];
