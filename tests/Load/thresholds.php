<?php

/*
|--------------------------------------------------------------------------
| Yük ve N+1 eşikleri (tek yer)
|--------------------------------------------------------------------------
| Süreler milisaniye, sayılar sorgu/istek adedidir. Ölçümler yerel (8 çekirdek / 16 GB) geliştirme makinesinde ve
| test veritabanında, küçük ölçekte alınır; eşikler üretim hedefi değil REGRESYON tabanıdır: bir değişiklik bu eşiği
| aştıysa yanıt süresi ya da sorgu sayısı belirgin biçimde kötüleşmiştir. Sunucu (php-fpm + önbellek) üzerindeki
| gerçek hedefler `ab` ile ayrıca ölçülür (bkz. blueprints/website-e2e-contract-tests.md §7.3).
*/

return [
    // Lisans `check`: tek istek için sorgu üst sınırı ve modül sayısından bağımsızlık (N+1 bekçisi).
    'license_check_max_queries' => 22,
    'license_check_query_growth_per_module' => 0,

    // Lisans `check` ardışık 50 istek (ayrı lisanslar): yanıt süresi yüzdelikleri (süreç içi, imza dahil).
    'license_check_p95_ms' => 400,
    'license_check_max_ms' => 1500,

    // Oran sınırı doğruluğu: saatlik `check` sınırı aşıldığında 429 sayısı tam beklenen olmalı.
    'rate_limit_exact' => true,

    // Webhook yığını: aynı imzalı olay tekrarında yalnız bir kayıt; 5xx sayısı sıfır.
    'webhook_burst_requests' => 60,
    'webhook_burst_max_5xx' => 0,

    // Panel listeleri: kayıt sayısı büyüyünce sorgu sayısı büyümemeli (N+1).
    'list_query_growth_rows' => 25,
    'list_query_growth_allowed' => 2,

    // Arama: tek sorgu için üst sınır ve süre.
    'search_max_queries' => 12,
    'search_p95_ms' => 400,

    // Herkese açık SSR sayfa (sıcak önbellek): süreç içi yanıt süresi ve tekrarlı istekte sorgu sayısı.
    'public_page_p95_ms' => 250,
    'public_page_max_queries' => 30,

    // Eşzamanlı HTTP yükü (isteğe bağlı, `LOAD_BASE_URL` ile): eşzamanlılık, istek sayısı, p95 ve 5xx.
    'http_concurrency' => 50,
    'http_requests' => 50,
    'http_p95_ms' => 1500,
    'http_max_5xx' => 0,
];
