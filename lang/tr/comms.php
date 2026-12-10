<?php

/*
| İletişim katmanı arayüz metinleri: kanal, durum, kategori, ciddiyet, kitle ve karar gerekçeleri; e-posta düzeni metinleri.
*/

return [

    'channels' => [
        'database' => 'Panel Bildirimi',
        'broadcast' => 'Canlı Bildirim',
        'mail' => 'E-posta',
        'sms' => 'SMS',
    ],

    'statuses' => [
        'queued' => 'Kuyrukta',
        'sending' => 'Gönderiliyor',
        'sent' => 'Gönderildi',
        'delivered' => 'Teslim Edildi',
        'failed' => 'Başarısız',
        'bounced' => 'Geri Döndü',
        'complained' => 'Şikayet Edildi',
        'suppressed' => 'Bastırıldı',
        'cancelled' => 'İptal Edildi',
    ],

    'event_types' => [
        'queued' => 'Kuyruğa Alındı',
        'sending' => 'Gönderim Başladı',
        'sent' => 'Gönderildi',
        'deferred' => 'Ertelendi',
        'delivered' => 'Teslim Edildi',
        'failed' => 'Başarısız',
        'bounced_soft' => 'Geçici Geri Dönüş',
        'bounced_hard' => 'Kalıcı Geri Dönüş',
        'complained' => 'Şikayet Edildi',
        'suppressed' => 'Bastırıldı',
        'retry_scheduled' => 'Yeniden Deneme Planlandı',
        'webhook_received' => 'Sağlayıcı Bildirimi Alındı',
    ],

    'categories' => [
        'security' => 'Güvenlik',
        'account' => 'Hesap',
        'billing' => 'Faturalama',
        'product' => 'Ürün',
        'marketing' => 'Pazarlama',
        'operations' => 'Operasyon',
    ],

    /* SMS sürücü hataları (`SmsFailure`): kayda dil-nötr kod yazılır, panelde bu metinlerle okunur. */
    'sms_failures' => [
        'connection' => ':provider bağlantı hatası: :detail',
        'rejected' => ':provider mesajı reddetti (kod :code).',
        'temporary' => ':provider geçici bir hata bildirdi (kod :code).',
        'missing_setting' => ':provider: :setting tanımlı değil.',
        'settings' => [
            'account_sid' => 'Hesap SID',
            'password' => 'Parola / Auth Token',
            'from' => 'Gönderen (numara ya da Messaging Service SID)',
            'usercode' => 'Kullanıcı kodu',
            'header' => 'Mesaj başlığı',
        ],
    ],

    'severities' => [
        'info' => 'Bilgi',
        'notice' => 'Duyuru',
        'warning' => 'Uyarı',
        'critical' => 'Kritik',
    ],

    'audiences' => [
        'staff' => 'Yöneticiler',
        'customer' => 'Müşteri',
        'contact' => 'İletişim Kişisi',
        'user' => 'İlgili Kullanıcı',
    ],

    'suppression_reasons' => [
        'bounce_hard' => 'Kalıcı Geri Dönüş',
        'bounce_soft' => 'Tekrarlayan Geçici Geri Dönüş',
        'complaint' => 'Şikayet',
        'invalid' => 'Geçersiz Adres',
        'unsubscribe' => 'Abonelikten Çıkış',
        'manual' => 'Elle Eklendi',
    ],

    'mail' => [
        'greeting' => 'Merhaba :name,',
        'greeting_anonymous' => 'Merhaba,',
        'footer' => 'Bu ileti, :brand hesabınızla ilgili bir işlem nedeniyle otomatik olarak gönderilmiştir.',
        'link_redacted' => 'Güvenliğiniz için bağlantı bu kayıtta saklanmaz; e-postanızdaki bağlantıyı kullanın.',
        'unsubscribe' => 'E-posta tercihlerini yönet veya abonelikten çık',
    ],

    /* Şablon yer tutucusu `{{ days:yol }}`: gün sayısı alıcı dilinde tekil/çoğul olarak yazılır (Almanca: "in 5 Tagen" kalıbı, yani yönelme hâli). */
    'units' => [
        'days' => ':count gün',
    ],

];
