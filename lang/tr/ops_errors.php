<?php

/*
| Hata sayfalarının metinleri (403, 404, 410, 419, 429, 500, 503 ve genel 4xx/5xx yedekleri). Başlıklar her sözcük büyük harfle,
| açıklamalar cümle düzeninde yazılır. Hiçbir metin marka, alan adı ya da teknik ayrıntı içermez.
*/

return [
    'reference' => 'Referans',
    '403' => ['title' => 'Erişim İzniniz Yok', 'message' => 'Bu sayfayı görüntülemek için gerekli yetkiye sahip değilsiniz.'],
    '404' => ['title' => 'Sayfa Bulunamadı', 'message' => 'Aradığınız sayfa bulunamadı ya da kaldırılmış olabilir.'],
    '410' => ['title' => 'İçerik Kaldırıldı', 'message' => 'Aradığınız içerik kalıcı olarak kaldırıldı ve artık yayında değil.'],
    '419' => ['title' => 'Oturum Süresi Doldu', 'message' => 'Sayfa uzun süre açık kaldığı için oturumunuz zaman aşımına uğradı. Sayfayı yenileyip yeniden deneyin.'],
    '429' => ['title' => 'Çok Fazla İstek', 'message' => 'Kısa sürede çok fazla istek gönderdiniz. Biraz bekleyip yeniden deneyin.'],
    '500' => ['title' => 'Bir Sorun Oluştu', 'message' => 'İsteğiniz işlenirken beklenmeyen bir hata oluştu. Sorun devam ederse aşağıdaki referansı destek ekibine iletin.'],
    '503' => ['title' => 'Kısa Süreli Bakım', 'message' => 'Hizmete şu an ulaşılamıyor. Kısa süre sonra yeniden deneyin.'],
    '4xx' => ['title' => 'İstek Tamamlanamadı', 'message' => 'İsteğiniz işlenemedi. Bilgileri kontrol edip yeniden deneyin.'],
    '5xx' => ['title' => 'Sunucu Hatası', 'message' => 'Sunucu isteğinizi şu an karşılayamıyor. Biraz sonra yeniden deneyin.'],
];
