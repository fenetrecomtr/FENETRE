<?php

/*
| Genel API, webhook ve geliştirici paneli metinleri (API hata gövdeleri dahil).
*/

return [
    'scopes' => [
        'api:access' => 'API erişimi (zorunlu temel kapsam)',
        'customers:read' => 'Müşterileri okuma',
        'licenses:read' => 'Lisansları okuma',
        'tickets:read' => 'Destek taleplerini okuma',
        'tickets:reply' => 'Destek taleplerini yanıtlama',
        'payments:read' => 'Ödemeleri okuma',
    ],
    'actions' => [
        'copy' => 'Kopyala',
        'close' => 'Kapat',
    ],
    'tags' => [
        'meta' => 'Servis durumu ve jeton bilgisi',
        'customers' => 'Müşteri kayıtları',
        'licenses' => 'Lisans kayıtları (lisans anahtarları asla dışarı verilmez)',
        'tickets' => 'Destek talepleri ve yanıtları',
        'payments' => 'Ödeme kayıtları',
    ],
    'openapi' => [
        'description' => 'Yönetim panelinin herkese açık REST API’si. Kimlik doğrulama, Bearer olarak gönderilen kişisel erişim jetonuyla yapılır.',
        'security' => 'Yönetim panelinden oluşturulan kişisel erişim jetonu. Etkin yetki, jeton kapsamı ile sahibinin güncel rol izinlerinin kesişimidir.',
        'ok' => 'Başarılı yanıt.',
        'unauthenticated' => 'Jeton eksik, geçersiz, süresi dolmuş veya iptal edilmiş.',
        'forbidden' => 'Jetonun gereken kapsamı yok ya da istek yapılamaz.',
        'validation_failed' => 'İstek doğrulamadan geçemedi.',
        'rate_limited' => 'Çok fazla istek. Retry-After başlığındaki süre sonunda yeniden deneyin.',
    ],
    'problems' => [
        'validation_failed' => [
            'title' => 'Doğrulama başarısız',
            'detail' => 'İstek geçersiz veri içeriyor.',
        ],
        'forbidden' => [
            'title' => 'Yasak',
            'detail' => 'Bu işlemi yapmaya yetkiniz yok.',
        ],
        'not_found' => [
            'title' => 'Bulunamadı',
            'detail' => 'İstenen kaynak mevcut değil.',
        ],
        'rate_limited' => [
            'title' => 'Çok fazla istek',
            'detail' => 'İstek sınırı aşıldı. Lütfen daha sonra yeniden deneyin.',
        ],
        'unauthenticated' => [
            'title' => 'Kimlik doğrulanmadı',
            'detail' => 'Geçerli bir erişim jetonu gerekli.',
        ],
        'method_not_allowed' => [
            'title' => 'Yöntem desteklenmiyor',
            'detail' => 'Bu HTTP yöntemi bu uçta desteklenmiyor.',
        ],
        'server_error' => [
            'title' => 'Sunucu hatası',
            'detail' => 'İstek işlenemedi. Destekle iletişime geçerken istek kimliğini belirtin.',
        ],
        'bad_request' => [
            'title' => 'Hatalı istek',
            'detail' => 'İstek anlaşılamadı.',
        ],
        'api_disabled' => [
            'title' => 'API devre dışı',
            'detail' => 'API şu anda devre dışı.',
        ],
        'ip_not_allowed' => [
            'title' => 'IP adresine izin verilmiyor',
            'detail' => 'Bu jeton IP adresinizden kullanılamaz.',
        ],
        'insufficient_scope' => [
            'title' => 'Yetersiz kapsam',
            'detail' => 'Jetonun bu uç için gereken kapsamı yok.',
            'detail_with_scope' => 'Jetonun gereken kapsamı yok: :scope.',
        ],
        'idempotency_key_invalid' => [
            'title' => 'Geçersiz idempotency anahtarı',
            'detail' => 'Idempotency-Key başlığı 1 ile 255 arasında yazdırılabilir ASCII karakterinden oluşmalıdır.',
        ],
        'idempotency_in_progress' => [
            'title' => 'İstek işleniyor',
            'detail' => 'Bu idempotency anahtarıyla gönderilen bir istek hâlâ işleniyor.',
        ],
        'idempotency_key_reused' => [
            'title' => 'Idempotency anahtarı yeniden kullanıldı',
            'detail' => 'Bu idempotency anahtarı daha önce farklı bir istekle kullanıldı.',
        ],
        'ticket_not_writable' => [
            'title' => 'Talep yazılamaz durumda',
            'detail' => 'Talep, mevcut durumunda bu yanıtı alamaz.',
        ],
    ],
    'tokens' => [
        'model' => 'API Jetonu',
        'plural' => 'API Jetonları',
        'never_used' => 'Hiç kullanılmadı',
        'fields' => [
            'name' => 'Ad',
            'description' => 'Açıklama',
            'owner' => 'Sahibi',
            'days' => 'Ömür (Gün)',
            'days_help' => '1 ile :max gün arasında.',
            'scopes' => 'Kapsamlar',
            'scopes_help' => 'Yalnızca sahibin rolünün izin verdiği kapsamlar listelenir.',
            'ip_allowlist' => 'İzinli IP Adresleri',
            'ip_allowlist_help' => 'İsteğe bağlı. IP adresleri veya CIDR aralıkları; kısıt istemiyorsanız boş bırakın.',
            'ip_allowlist_required' => 'Zorunlu. IP adresleri veya CIDR aralıkları.',
            'ip_invalid' => 'Geçerli bir IP adresi veya CIDR aralığı girin.',
            'expires_at' => 'Bitiş',
            'last_used' => 'Son Kullanım',
            'status' => 'Durum',
        ],
        'status' => [
            'active' => 'Etkin',
            'revoked' => 'İptal Edildi',
            'expired' => 'Süresi Doldu',
        ],
        'actions' => [
            'create' => 'API Jetonu Oluştur',
            'usage' => 'Kullanım',
            'renew' => 'Yenile',
            'revoke' => 'İptal Et',
        ],
        'created' => [
            'title' => 'Jeton Oluşturuldu',
            'body' => 'Bu jetonu şimdi kopyalayın. Yalnızca bir kez gösterilir ve sonradan görüntülenemez.',
        ],
        'renew' => [
            'heading' => 'Jetonu Yenile',
            'description' => 'Aynı ayarlarla yeni bir jeton oluşturulur. Eski jeton :hours saat sonra çalışmaz.',
        ],
        'revoke' => [
            'heading' => 'Jetonu İptal Et',
            'description' => 'Jeton hemen çalışmaz hâle gelir. Bu işlem geri alınamaz.',
            'done' => 'Jeton iptal edildi.',
        ],
        'usage' => [
            'heading' => '“:name” Kullanımı',
            'summary' => 'Son 30 gün: :requests istek, :errors hata, :limited sınıra takılan.',
        ],
        'errors' => [
            'lifetime' => 'Ömür 1 ile :max gün arasında olmalıdır.',
            'allowlist_required' => 'Yeni jetonlar için IP izin listesi zorunludur.',
            'owner_missing' => 'Jeton sahibi artık mevcut değil.',
            'not_renewable' => 'Yalnız etkin jeton yenilenebilir; iptal edilmiş veya süresi dolmuş jeton için yeni jeton oluşturun.',
            'unknown_scope' => 'Bilinmeyen kapsam: :scope.',
            'scope_not_granted' => 'Jeton sahibinin bu kapsamı kullanma izni yok: :scope.',
        ],
    ],
    'webhooks' => [
        'model' => 'Webhook Ucu',
        'plural' => 'Webhook Uçları',
        'test_queued' => 'Test olayı kuyruğa alındı.',
        'fields' => [
            'name' => 'Ad',
            'url' => 'Adres',
            'url_help' => 'Herkese açık bir HTTPS adresi olmalıdır. Özel ve iç ağ adresleri engellenir.',
            'description' => 'Açıklama',
            'events' => 'Olaylar',
            'events_count' => 'Olaylar',
            'status' => 'Durum',
            'last_success' => 'Son Başarı',
            'last_failure' => 'Son Hata',
            'consecutive_failures' => 'Ardışık Hata',
        ],
        'status' => [
            'active' => 'Etkin',
            'disabled' => 'Devre Dışı',
            'auto_disabled' => 'Otomatik Devre Dışı',
        ],
        'actions' => [
            'create' => 'Webhook Ucu Oluştur',
            'test' => 'Test Olayı Gönder',
            'enable' => 'Etkinleştir',
            'disable' => 'Devre Dışı Bırak',
            'rotate' => 'Gizli Anahtarı Yenile',
        ],
        'rotate' => [
            'heading' => 'Gizli Anahtarı Yenile',
            'description' => 'Yeni bir gizli anahtar üretilir. Alıcıların kesintisiz geçiş yapabilmesi için eski anahtar :hours saat daha geçerli kalır.',
        ],
        'secret' => [
            'title' => 'İmza Gizli Anahtarı',
            'body' => 'Bu gizli anahtarı şimdi kopyalayın. Yalnızca bir kez gösterilir ve sonradan görüntülenemez.',
        ],
        'errors' => [
            'limit' => 'En fazla :max webhook ucu tanımlanabilir; sınıra ulaşıldı.',
            'payload_expired' => 'Bu teslimatın yükü saklama süresi nedeniyle silindi; yeniden oynatılamaz.',
        ],
        'url_errors' => [
            'malformed' => 'Adres biçimi geçersiz.',
            'userinfo' => 'Adres kimlik bilgisi içermemelidir.',
            'scheme' => 'Adres HTTPS kullanmalıdır.',
            'port' => 'Bu porta izin verilmiyor.',
            'unresolvable' => 'Ana makine adı çözümlenemedi.',
            'private_address' => 'Adres özel veya iç ağ adresine işaret ediyor.',
        ],
        'events' => [
            'license' => [
                'issued' => 'Lisans verildi',
                'activated' => 'Lisans etkinleştirildi',
                'expiring' => 'Lisans süresi dolmak üzere',
                'expired' => 'Lisans süresi doldu',
                'suspended' => 'Lisans askıya alındı',
                'revoked' => 'Lisans iptal edildi',
                'module_granted' => 'Lisans modülü tanımlandı',
            ],
            'release' => [
                'published' => 'Sürüm yayınlandı',
            ],
            'payment' => [
                'succeeded' => 'Ödeme başarılı',
                'failed' => 'Ödeme başarısız',
                'refunded' => 'Ödeme iade edildi',
            ],
            'subscription' => [
                'renewed' => 'Abonelik yenilendi',
                'renewal_failed' => 'Abonelik yenilenemedi',
                'cancelled' => 'Abonelik iptal edildi',
            ],
            'billing' => [
                'invoice_issued' => 'Fatura kesildi',
                'invoice_overdue' => 'Fatura vadesi geçti',
            ],
            'support' => [
                'ticket_created' => 'Destek talebi oluşturuldu',
                'ticket_replied_customer' => 'Müşteri talebi yanıtladı',
            ],
            'webhook' => [
                'test' => 'Test olayı',
            ],
        ],
    ],
    'deliveries' => [
        'model' => 'Webhook Teslimatı',
        'plural' => 'Webhook Teslimatları',
        'fields' => [
            'created_at' => 'Zaman',
            'endpoint' => 'Uç',
            'event' => 'Olay',
            'attempt' => 'Deneme',
            'status' => 'Durum',
            'response_status' => 'HTTP Durumu',
            'duration' => 'Süre',
        ],
        'status' => [
            'pending' => 'Bekliyor',
            'retrying' => 'Yeniden Deneniyor',
            'succeeded' => 'Başarılı',
            'failed' => 'Başarısız',
            'abandoned' => 'Vazgeçildi',
        ],
        'actions' => [
            'response' => 'Yanıtı Gör',
            'replay' => 'Yeniden Oynat',
        ],
        'response' => [
            'heading' => 'Alıcı Yanıtı',
            'empty' => 'Yanıt alınamadı.',
        ],
        'replay' => [
            'heading' => 'Teslimatı Yeniden Oynat',
            'description' => 'Teslimat, aynı olay kimliğiyle yeni bir teslimat kaydı olarak yeniden gönderilir.',
            'done' => 'Teslimat yeniden oynatılmak üzere kuyruğa alındı.',
        ],
    ],
    'overview' => [
        'navigation' => 'API Genel Bakış',
        'title' => 'API Genel Bakış',
        'download' => 'OpenAPI Belgesini İndir',
        'columns' => [
            'scope' => 'Kapsam',
            'description' => 'Açıklama',
            'method' => 'Yöntem',
            'path' => 'Yol',
            'required_scope' => 'Gereken Kapsam',
            'summary' => 'Özet',
        ],
        'sections' => [
            'base' => 'Taban Adres',
            'scopes' => 'Kapsamlar',
            'endpoints' => 'Uçlar',
        ],
    ],
    'console' => [
        'openapi_written' => 'OpenAPI belgesi yazıldı: :path',
        'prune_done' => ':logs API günlük kaydı budandı, :payloads webhook yükü temizlendi.',
        'recover_done' => ':count teslimat yeniden kuyruğa alındı.',
    ],

    'settings' => [
        'navigation' => 'API Ayarları',
        'title' => 'API Ayarları',
        'intro' => 'Boş bırakılan alan ortam (.env) değerini kullanır; dolu alan o değeri geçersiz kılar. Güvenlik anahtarları ve SSRF kuralları panelden değiştirilemez.',
        'environment_default' => 'Ortam Varsayılanı',
        'on' => 'Açık',
        'off' => 'Kapalı',
        'sections' => [
            'access' => 'Erişim ve Sınırlar',
            'webhooks' => 'Giden Webhook’lar',
        ],
        'fields' => [
            'enabled' => 'API Durumu',
            'require_ip_allowlist' => 'IP İzin Listesi Zorunlu',
            'token_default_days' => 'Varsayılan Jeton Ömrü (Gün)',
            'token_max_days' => 'En Uzun Jeton Ömrü (Gün)',
            'rate_limit_per_minute' => 'Dakikalık İstek Sınırı (Jeton Başına)',
            'webhooks_enabled' => 'Webhook Durumu',
            'webhooks_max_endpoints' => 'En Çok Webhook Ucu',
        ],
    ],
];
