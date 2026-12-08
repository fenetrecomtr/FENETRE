<?php

/*
| Destek: gelen e-posta hattı ve ERP ucu metinleri.
*/

return [
    'empty_body' => '(İleti metni boş)',
    'no_subject' => '(Konu yok)',
    'erp_errors' => [
        'https_required' => 'Bu uç yalnızca HTTPS ile kullanılabilir.',
        'malformed_json' => 'İstek gövdesi geçerli bir JSON nesnesi olmalıdır.',
        'payload_too_large' => 'İstek gövdesi izin verilen boyutu aşıyor.',
        'unsupported_media_type' => 'İstek JSON olarak (Content-Type: application/json) gönderilmelidir.',
        'validation_failed' => 'İstekteki bazı alanlar geçersiz.',
        'license_not_entitled' => 'Bu lisans için destek erişimi yok.',
        'request_rejected' => 'İstek kabul edilemedi.',
        'unavailable' => 'Destek hattı geçici olarak kullanılamıyor. Lütfen daha sonra yeniden deneyin.',
        'ticket_not_found' => 'Talep bulunamadı.',
        'rate_limited' => 'Çok fazla istek gönderildi. Lütfen daha sonra yeniden deneyin.',
    ],
    'notes' => [
        'unverified_sender' => 'Bu ileti :ticket_no numaralı talebe yanıt gibi görünüyordu, ancak gönderen o talebin istekçisi veya izleyicisi olarak doğrulanamadı. Yeni talep olarak açıldı; gerekirse elle birleştirin.',
        'attachments_rejected' => 'Bazı ekler güvenlik denetiminden geçemedi ve kaydedilmedi:',
        'attachment_line' => '- :name (:reason)',
        'erp_diagnostics' => 'ERP tanılama bilgisi:',
    ],
    'attachment_reasons' => [
        'too_many' => 'ek sayısı sınırı aşıldı',
        'total_too_large' => 'toplam ek boyutu sınırı aşıldı',
        'empty' => 'dosya boş',
        'too_large' => 'dosya çok büyük',
        'blocked_extension' => 'yürütülebilir veya güvensiz dosya türü',
        'extension_not_allowed' => 'dosya türüne izin verilmiyor',
        'mime_mismatch' => 'dosya içeriği uzantısıyla uyuşmuyor',
        'suspicious_content' => 'şüpheli içerik',
        'storage_failed' => 'dosya kaydedilemedi',
    ],
    'commands' => [
        'imap_disabled' => 'IMAP yoklaması kapalı.',
        'polled' => ':count ileti işlendi.',
        'queued' => ':count posta kutusu yoklama için kuyruğa alındı.',
    ],
    'alerts' => [
        'mailbox_disabled' => [
            'title' => 'Posta Kutusu Devre Dışı Kaldı',
            'body' => ':mailbox kutusu ardışık hatalar nedeniyle kapatıldı; gelen postalar okunmuyor. Son hata: :error',
        ],
        'mailbox_reset' => [
            'title' => 'Posta Kutusu İzleme Noktası Sıfırlandı',
            'body' => ':mailbox klasörünün UIDVALIDITY değeri değişti; kutu baştan okunuyor, daha önce işlenen iletiler yinelenen olarak atlanır.',
        ],
        'inbound_flood' => [
            'title' => 'Gelen e-posta sel sınırı aşıldı',
            'body' => ':sender adresinden :mailbox kutusuna gelen iletiler sel sınırı nedeniyle yok sayılıyor. Adres sahte olarak kullanılıyor olabilir.',
        ],
    ],
];
