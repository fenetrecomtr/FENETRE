<?php

/*
|--------------------------------------------------------------------------
| Dış sistemlerden gelen imzalı çağrılar (önek: /hooks, grup: api — oturum ve CSRF yok)
|--------------------------------------------------------------------------
| Kayıtlar kendi görevleri tarafından, imza/zaman doğrulama ara katmanıyla birlikte eklenir:
|  - ödeme sağlayıcısı olayları (Faturalama),
|  - gelen destek e-postası (Destek),
|  - izleme sinyali (heartbeat) uçları (İzleme),
|  - e-posta/SMS teslimat geri bildirimleri (İletişim).
*/

// Her alan kendi dosyasını `routes/hooks/` altına koyar (billing.php, support.php, monitoring.php, comms.php).
foreach (glob(__DIR__.'/hooks/*.php') ?: [] as $hookFile) {
    require $hookFile;
}
