<?php

/*
| Kontrol Paneli veri katmanı metinleri: güvenlik danışmanı uyarıları, tercih doğrulama iletileri ve komut çıktıları.
| Arayüz başlıkları her sözcük büyük harfle, cümleler Türkçe yazım kuralına göre yazılır.
*/

return [

    'security' => [
        'checks' => [
            'security_txt' => [
                'title' => 'security.txt Geçerlilik Süresi',
                'disabled' => 'security.txt yayında değil; güvenlik araştırmacıları size ulaşamaz.',
                'missing_expires' => 'security.txt dosyasında zorunlu “Expires” alanı yok.',
                'expired' => 'security.txt süresi :date tarihinde doldu; dosya artık yayımlanmıyor.',
                'expiring' => 'security.txt :days gün içinde (:date) sona erecek. Geçerlilik süresini uzatın.',
            ],
            'signing_key' => [
                'title' => 'Lisans İmzalama Anahtarı',
                'no_active_key' => 'Etkin lisanslar var ama etkin bir imzalama anahtarı yok.',
                'rotation_due' => 'Etkin imzalama anahtarı :days gündür kullanımda ve devreye hazır bir sonraki anahtar yok. Anahtar dönüşümünü planlayın.',
            ],
            'admin_mfa' => [
                'title' => 'Yönetici Çok Adımlı Doğrulaması',
                'uncovered' => ':count yönetici hesabında çok adımlı doğrulama kurulu değil.',
            ],
            'failed_logins' => [
                'title' => 'Başarısız Giriş Denemeleri',
                'spike' => 'Son bir saatte :count hatalı parola denemesi yapıldı.',
            ],
            'locked_accounts' => [
                'title' => 'Kilitli Hesaplar',
                'locked' => ':count yönetici hesabı şu anda kilitli.',
            ],
            'unsigned_release' => [
                'title' => 'İmzasız Sürümler',
                'unsigned' => 'Yayında olan :count sürümün özeti veya imzası eksik; istemciler paketi doğrulayamaz.',
            ],
            'failed_jobs' => [
                'title' => 'Başarısız Arka Plan İşleri',
                'failed' => 'Son 24 saatte :count arka plan işi başarısız oldu.',
            ],
            'realtime' => [
                'title' => 'Gerçek Zamanlı Bağlantı',
                'unreachable' => 'Gerçek zamanlı sunucuya (bağlantı noktası :port) ulaşılamıyor; paneller yoklama ile güncellenir.',
            ],
            'search' => [
                'title' => 'Arama Motoru',
                'unreachable' => 'Gelişmiş arama motoruna ulaşılamıyor; arama geçici olarak veritabanı motoruyla çalışıyor.',
            ],
            'debug_mode' => [
                'title' => 'Hata Ayıklama Modu',
                'enabled' => 'Canlı ortamda hata ayıklama modu açık; ayrıntılı hata sayfaları iç bilgi sızdırabilir.',
            ],
        ],
    ],

    'preferences' => [
        'version_conflict' => 'Düzen başka bir sekmede değiştirildi. Sayfayı yenileyip tekrar deneyin.',
        'unknown_widget' => 'Geçersiz bileşen seçimi.',
        'not_hideable' => 'Bu bileşen gizlenemez.',
        'invalid_span' => 'Geçersiz bileşen genişliği.',
    ],

    'commands' => [
        'snapshot_done' => 'Günlük ölçüm tarihçesi yazıldı (:count yeni satır).',
        'warm_done' => 'Kontrol paneli önbelleği ısıtıldı.',
        'prune_done' => 'Temizlendi: :dismissals erteleme kaydı, :recent son kayıt satırı.',
    ],

];
