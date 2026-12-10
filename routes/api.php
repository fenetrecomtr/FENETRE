<?php

/*
| Sürümlü genel API (`v1`) tek kimlik doğrulama yolunu taşır: jeton sahibini `GET /api/v1/me` döndürür (IP izin listesi, kapsam,
| API kapatma anahtarı ve günlük denetimleriyle). Çerçevenin `/api/user` iskeleti bilerek yoktur: bu denetimleri atlıyordu.
*/

// Sürümlü genel API ve alan uçları `routes/api/*.php` altındadır (v1.php, support-erp.php ...); her alan kendi dosyasını ekler.
foreach (glob(__DIR__.'/api/*.php') ?: [] as $apiFile) {
    require $apiFile;
}
