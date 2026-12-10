<?php

/*
|--------------------------------------------------------------------------
| Dış sistemlerden gelen imzalı çağrılar (önek: /hooks, grup: api — oturum ve CSRF yok)
|--------------------------------------------------------------------------
| Kayıtlar kendi görevleri tarafından, imza/zaman doğrulama ara katmanıyla birlikte eklenir:
|  - ödeme sağlayıcısı olayları (Faturalama),
|  - e-posta/SMS teslimat geri bildirimleri (İletişim).
| Gelen destek e-postası ve izleme sinyali (heartbeat) uçları /hooks altında değil, /api altındadır.
*/

// Her alan kendi dosyasını `routes/hooks/` altına koyar (billing.php, comms.php).
foreach (glob(__DIR__.'/hooks/*.php') ?: [] as $hookFile) {
    require $hookFile;
}
