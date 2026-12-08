<?php

/*
| Lisans sunucusu: enum etiketleri, API hata iletileri ve imza anahtarı komut metinleri.
*/

return [
    'statuses' => [
        'active' => 'Etkin',
        'suspended' => 'Askıda',
        'revoked' => 'İptal edildi',
    ],
    'verdicts' => [
        'active' => 'Etkin',
        'invalid' => 'Geçersiz',
        'expired' => 'Süresi doldu',
        'domain_mismatch' => 'Alan adı uyuşmuyor',
        'suspended' => 'Askıda',
    ],
    'activation_statuses' => [
        'active' => 'Bağlı',
        'released' => 'Sıfırlandı',
    ],
    'grant_effects' => [
        'grant' => 'Ekle',
        'deny' => 'Çıkar',
    ],
    'request_statuses' => [
        'open' => 'Açık',
        'in_progress' => 'İşlemde',
        'granted' => 'Tanımlandı',
        'declined' => 'Reddedildi',
        'cancelled' => 'İptal edildi',
    ],
    'release_statuses' => [
        'processing' => 'İşleniyor',
        'failed' => 'Başarısız',
        'draft' => 'Taslak',
        'published' => 'Yayında',
        'withdrawn' => 'Geri çekildi',
    ],
    'endpoints' => [
        'activate' => 'Etkinleştirme',
        'check' => 'Denetim',
        'module/request' => 'Modül talebi',
        'update/check' => 'Güncelleme denetimi',
        'update/download' => 'Güncelleme indirme',
        'update/package' => 'Paket indirme',
    ],
    'outcomes' => [
        'active' => 'Etkin',
        'invalid' => 'Geçersiz',
        'expired' => 'Süresi doldu',
        'suspended' => 'Askıda',
        'domain_mismatch' => 'Alan adı uyuşmuyor',
        'validation_failed' => 'Doğrulama hatası',
        'rate_limited' => 'Oran sınırı',
        'signing_unavailable' => 'İmza kullanılamıyor',
        'link_invalid' => 'Geçersiz bağlantı',
        'not_found' => 'Bulunamadı',
        'error' => 'Hata',
    ],
    'key_statuses' => [
        'next' => 'Sıradaki',
        'active' => 'Etkin',
        'retired' => 'Emekli',
    ],
    'reasons' => [
        'sharing_detected' => 'Lisans paylaşımı şüphesi nedeniyle otomatik askıya alındı.',
    ],
    'errors' => [
        'malformed_json' => 'İstek gövdesi geçerli bir JSON nesnesi değil.',
        'payload_too_large' => 'İstek gövdesi çok büyük.',
        'unsupported_media_type' => 'İçerik türü JSON olmalıdır.',
        'validation_failed' => 'İstek alanları geçersiz.',
        'rate_limited' => 'Çok fazla istek. Lütfen daha sonra yeniden deneyin.',
        'method_not_allowed' => 'Bu uç nokta yalnızca POST kabul eder.',
        'signing_unavailable' => 'İmza hizmeti şu anda kullanılamıyor.',
        'server_error' => 'Beklenmeyen bir sunucu hatası oluştu.',
        'invalid_download_link' => 'İndirme bağlantısı geçersiz veya süresi dolmuş.',
        'not_found' => 'İstenen kaynak bulunamadı.',
    ],
    'keys' => [
        'generated' => 'İmza anahtarı üretildi: :kid (durum: :status).',
        'fingerprint' => 'Parmak izi (SHA-256): :fingerprint',
        'healthy' => 'İmza anahtarları sağlıklı.',
        'columns' => [
            'key' => 'Anahtar',
            'issue' => 'Sorun',
        ],
        'issues' => [
            'directory_unsafe' => 'Anahtar dizini güvensiz: proje dizininin dışında, mutlak bir yol olmalıdır.',
            'directory_missing' => 'Anahtar dizini bulunamadı.',
            'directory_permissions' => 'Anahtar dizininin izinleri gevşek (yalnızca sahibine açık olmalı, 0700).',
            'no_active_key' => 'Etkin imza anahtarı yok.',
            'file_missing' => 'Özel anahtar dosyası bulunamadı veya okunamıyor.',
            'file_permissions' => 'Özel anahtar dosyasının izinleri gevşek (yalnızca sahibi okuyabilmeli, 0400).',
            'file_unreadable' => 'Özel anahtar çözülemiyor (bozuk dosya veya yanlış parola).',
            'fingerprint_mismatch' => 'Özel anahtar, kayıtlı genel anahtarla eşleşmiyor.',
        ],
        'errors' => [
            'invalid_kid' => 'Anahtar kimliği yalnızca küçük harf, rakam ve tire içerebilir (en çok 32 karakter).',
            'bits_too_small' => 'RSA anahtar uzunluğu en az :bits bit olmalıdır.',
            'min_client_version_required' => '--next için --min-client-version (X.Y.Z) zorunludur.',
            'active_exists' => 'Etkin bir anahtar zaten var; rotasyon için --next kullanın.',
            'kid_taken' => 'Bu anahtar kimliği zaten kullanılıyor.',
            'file_exists' => 'Bu kimlik için anahtar dosyası zaten var; üzerine yazılmaz.',
            'directory_not_configured' => 'Anahtar dizini yapılandırılmamış (LICENSE_SIGNING_KEYS_DIRECTORY).',
            'directory_unsafe' => 'Anahtar dizini mutlak bir yol olmalı ve proje dizininin (storage ve public dahil) dışında kalmalıdır.',
            'generation_failed' => 'Anahtar çifti üretilemedi.',
            'write_failed' => 'Özel anahtar dosyası yazılamadı.',
            'not_next' => 'Yalnızca “sıradaki” anahtar etkinleştirilebilir.',
            'licenses_remaining' => 'Bu anahtara henüz geçmeyen :count lisans var.',
            'next_unusable' => 'Sıradaki anahtarın özel dosyası eksik, izinsiz ya da genel anahtarıyla uyuşmuyor; etkinleştirilirse tüm lisanslar imzasız kalır. Önce anahtar dosyasını onarın.',
            'cannot_retire_active' => 'Etkin anahtar emekli edilemez.',
            'licenses_pinned' => 'Bu anahtara bağlı lisanslar olduğundan emekli edilemez.',
        ],
    ],
    'health' => [
        'healthy' => 'Lisans sunucusu sağlıklı.',
        'columns' => [
            'severity' => 'Düzey',
            'issue' => 'Sorun',
        ],
        'severity' => [
            'error' => 'Hata',
            'warning' => 'Uyarı',
        ],
        'issues' => [
            'app_url_not_https' => 'APP_URL https ile başlamıyor; indirme adresleri ERP tarafından reddedilir.',
            'app_url_local' => 'APP_URL yerel bir adres gösteriyor; canlıda gerçek alan adı olmalıdır.',
            'proxy_untrusted' => 'İstekler vekil başlığı taşıyor ama TRUSTED_PROXIES boş; oran sınırları tüm istemcileri tek adres sayar.',
            'clock_skew' => 'Sunucu saati harici kaynaktan :detail sn sapıyor; ERP istemcileri cevapları reddedebilir.',
            'clock_database_skew' => 'Uygulama saati veritabanı saatinden :detail sn sapıyor.',
            'clock_source_unreachable' => 'Harici saat kaynağına ulaşılamadı.',
        ],
    ],
    'reencrypt' => [
        'checked' => 'Denetlendi: :count lisans anahtarı çözülebilir ve tutarlı (hiçbir şey yazılmadı).',
        'done' => 'Yeniden şifrelendi: :count lisans anahtarı.',
        'failed' => 'Çözülemeyen ya da özeti tutmayan :count kayıt değiştirilmedi. Eski APP_KEY değerini APP_PREVIOUS_KEYS içine koyduğunuzdan emin olun.',
    ],
];
