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

    'decision_reasons' => [
        'allowed' => 'İzin verildi',
        'forced_critical' => 'Kritik olay: tercihler aşıldı',
        'rule_disabled' => 'Bildirim kuralında kapalı',
        'user_disabled' => 'Kullanıcı tercihinde kapalı',
        'permission_missing' => 'Alıcının bu olay için yetkisi yok',
        'no_address' => 'Alıcının bu kanal için adresi yok',
        'suppressed' => 'Adres bastırma listesinde',
        'unsubscribed' => 'Alıcı bu kategoriden çıkmış',
        'digested' => 'Bildirim özet e-postasına alındı',
        'opt_in_missing' => 'Alıcının onayı yok',
        'inactive_recipient' => 'Alıcı etkin değil',
        'template_inactive' => 'Şablon pasif',
        'channel_unsupported' => 'Kanal bu alıcı için kullanılamaz',
    ],

    'mail' => [
        'greeting' => 'Merhaba :name,',
        'greeting_anonymous' => 'Merhaba,',
        'footer' => 'Bu ileti, :brand hesabınızla ilgili bir işlem nedeniyle otomatik olarak gönderilmiştir.',
        'link_redacted' => 'Güvenliğiniz için bağlantı bu kayıtta saklanmaz; e-postanızdaki bağlantıyı kullanın.',
        'unsubscribe' => 'E-posta tercihlerini yönet veya abonelikten çık',
    ],

];
