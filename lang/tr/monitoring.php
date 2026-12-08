<?php

/*
| İzleme: durum, neden, hata kodu, olay ve bakım etiketleri (enum etiketlerinin tek kaynağı).
*/

return [
    'states' => [
        'up' => 'Çalışıyor',
        'degraded' => 'Yavaşlayan',
        'down' => 'Kapalı',
        'stale' => 'Bayat',
        'flapping' => 'Dalgalı',
        'pending' => 'Beklemede',
        'paused' => 'Duraklatıldı',
        'maintenance' => 'Bakımda',
    ],
    'outcomes' => [
        'ok' => 'Başarılı',
        'slow' => 'Yavaş',
        'fail' => 'Başarısız',
    ],
    'failure_codes' => [
        'dns' => 'Alan adı çözümlenemedi',
        'connect' => 'Bağlantı kurulamadı',
        'timeout' => 'Zaman aşımı',
        'tls' => 'TLS sertifika hatası',
        'http_status' => 'Beklenmeyen HTTP durumu',
        'keyword' => 'Anahtar sözcük bulunamadı',
        'redirect' => 'İzin verilmeyen yönlendirme',
        'blocked_target' => 'Engellenen hedef',
        'body_too_large' => 'Yanıt gövdesi çok büyük',
        'unknown' => 'Bilinmeyen hata',
    ],
    'reasons' => [
        'healthy' => 'Sağlıklı',
        'slow_response' => 'Yavaş yanıt',
        'intermittent_failures' => 'Aralıklı hatalar',
        'tls_expiring' => 'Sertifika yakında bitiyor',
        'connection_failed' => 'Bağlantı kurulamadı',
        'dns_failed' => 'Alan adı çözümlenemedi',
        'timeout' => 'Zaman aşımı',
        'tls_error' => 'TLS sertifika hatası',
        'http_error' => 'HTTP hatası',
        'keyword_missing' => 'Anahtar sözcük bulunamadı',
        'redirect_blocked' => 'Yönlendirme engellendi',
        'blocked_target' => 'Hedef engellendi',
        'no_signal' => 'Sinyal alınamıyor',
        'lost_contact' => 'İletişim kayboldu',
        'flapping' => 'Durum sürekli değişiyor',
        'probe_blocked_suspected' => 'Denetim engelleniyor olabilir',
        'maintenance' => 'Planlı bakımda',
        'paused' => 'İzleme duraklatıldı',
        'awaiting_first_check' => 'İlk denetim bekleniyor',
        'engine_stopped' => 'İzleme motoru durdu',
        'client_reported_failure' => 'İstemci sorun bildirdi',
    ],
    'sources' => [
        'license' => 'Lisans (otomatik)',
        'manual' => 'Elle',
    ],
    'recurrences' => [
        'none' => 'Tekrarlanmaz',
        'daily' => 'Her Gün',
        'weekly' => 'Her Hafta',
        'monthly' => 'Her Ay',
    ],
    'channels' => [
        'database' => 'Yönetici Bildirimi',
        'mail' => 'E-posta',
    ],
    'periods' => [
        'day' => 'Son 24 Saat',
        'week' => 'Son 7 Gün',
        'month30' => 'Son 30 Gün',
        'quarter' => 'Son 90 Gün',
        'calendar_month' => 'Bu Ay',
    ],
    'incident' => [
        'types' => [
            'down' => 'Kapalı',
            'degraded' => 'Yavaşlayan',
            'stale' => 'Bayat',
            'flapping' => 'Dalgalı',
            'certificate' => 'Sertifika',
            'manual' => 'Elle Açılan',
        ],
        'statuses' => [
            'open' => 'Açık',
            'acknowledged' => 'Kabul Edildi',
            'resolved' => 'Çözüldü',
        ],
        'resolve_reasons' => [
            'recovered' => 'Düzeldi',
            'manual' => 'Elle Çözüldü',
            'installation_removed' => 'Kurulum Kaldırıldı',
            'monitoring_disabled' => 'İzleme Kapatıldı',
        ],
        'update_kinds' => [
            'investigating' => 'Araştırılıyor',
            'identified' => 'Belirlendi',
            'monitoring' => 'İzleniyor',
            'resolved' => 'Çözüldü',
            'note' => 'Not',
        ],
    ],
];
