<?php

/*
| Dış kanal altyapısı metinleri: e-posta DNS sağlık denetimi ve kanal komutlarının çıktıları.
*/

return [
    'dns' => [
        'no_domain' => 'Gönderen alan adı belirlenemedi; e-posta gönderen adresini veya DNS alan adı ayarını tanımlayın.',
        'spf_missing' => 'SPF kaydı bulunamadı. Gönderim sunucularınızı yetkilendiren bir “v=spf1” TXT kaydı ekleyin.',
        'spf_multiple' => 'Birden fazla SPF kaydı var. Alıcılar bunu hata sayar; kayıtları tek bir kayıtta birleştirin.',
        'spf_permissive' => 'SPF kaydı her göndericiye izin veriyor. Kaydı “~all” veya “-all” ile bitirin.',
        'spf_ok' => 'SPF kaydı geçerli.',
        'dkim_no_selector' => 'DKIM seçicisi tanımlı değil; denetlenecek seçiciyi ayarlardan ekleyin.',
        'dkim_missing' => '“:selector” seçicisi için geçerli bir DKIM açık anahtarı bulunamadı.',
        'dkim_ok' => '“:selector” seçicisi için DKIM açık anahtarı geçerli.',
        'dmarc_missing' => 'DMARC kaydı bulunamadı. “_dmarc” adına bir “v=DMARC1” TXT kaydı ekleyin.',
        'dmarc_monitoring_only' => 'DMARC politikası yalnızca izleme modunda (“p=none”). Hazır olduğunda “quarantine” veya “reject” kullanın.',
        'dmarc_ok' => 'DMARC kaydı geçerli ve koruma politikası etkin.',
    ],
    'commands' => [
        'inbound_not_configured' => 'Geri dönüş kutusu yapılandırılmamış; okuma atlandı.',
        'inbound_done' => ':read ileti okundu: :processed işlendi, :ignored yok sayıldı, :duplicate yinelenen.',
        'prune_done' => 'Gönderim günlüğü temizlendi: :bodies_purged gövde boşaltıldı, :messages_deleted kayıt silindi, :inbound_deleted gelen olay silindi.',
        'digest_more' => '... ve :count bildirim daha',
        'digests_done' => 'Günlük özet gönderimi tamamlandı: :count özet gönderildi.',
        'sms_reports_done' => 'SMS raporları işlendi: :processed güncellendi, :ignored yok sayıldı, :duplicate yinelenen.',
        'dns_check' => 'Kontrol',
        'dns_status' => 'Durum',
        'dns_host' => 'DNS Adı',
        'dns_message' => 'Açıklama',
    ],
];
