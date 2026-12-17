<?php

/*
| Genel site formları (iletişim ve demo talebi): form başlıkları, düğmeler, teşekkür metinleri, bildirimler, rıza satırı ve
| iletişim bilgileri kartı etiketleri. Alan etiketleri ve doğrulama iletileri `site_ui.forms` altındadır.
| Panelde yazılan blok metinleri (başlık, giriş, teşekkür) veritabanındadır; buradakiler yalnız varsayılanlardır.
*/

return [
    'forms' => [
        'contact' => [
            'title' => 'İletişim Formu',
            'submit' => 'Mesajı Gönder',
            'thanks_title' => 'Mesajınız Alındı',
            'thanks_text' => 'Mesajınız bize ulaştı. En kısa sürede sizinle iletişime geçeceğiz.',
        ],
        'demo_request' => [
            'title' => 'Demo Talebi',
            'submit' => 'Demo Talep Et',
            'thanks_title' => 'Demo Talebiniz Alındı',
            'thanks_text' => 'Talebinizi aldık. Ekibimiz demo için sizinle iletişime geçecek.',
        ],
    ],
    'notices' => [
        'invalid' => 'Formda eksik ya da hatalı alanlar var. Lütfen işaretli alanları düzeltip tekrar gönderin.',
        'resubmit' => 'Güvenlik doğrulaması tamamlanamadı. Bilgileriniz korundu; lütfen formu tekrar gönderin.',
    ],
    'consent' => [
        'label' => 'Kişisel verilerimin :policy kapsamında işlenmesini kabul ediyorum.',
        'policy' => 'Gizlilik Politikası',
        'plain' => 'Kişisel verilerimin işlenmesini kabul ediyorum.',
    ],
    'trap' => 'Bu alanı boş bırakın',
    'captcha' => [
        'noscript' => 'Bot doğrulaması JavaScript gerektirir. Formu göndermek için JavaScript’i etkinleştirin.',
    ],
    'contact' => [
        'title' => 'İletişim Bilgileri',
        'description' => 'Bizimle telefon, WhatsApp veya e-posta ile iletişime geçebilir ya da adresimize uğrayabilirsiniz.',
        'phone' => 'Telefon',
        'whatsapp' => 'WhatsApp',
        'email' => 'E-posta',
        'live_support' => 'Canlı Destek',
        'live_support_action' => 'Sohbet Başlat',
        'address' => 'Adres',
        'directions' => 'Yol Tarifi',
        'hours' => 'Çalışma Saatleri',
        'closed' => 'Kapalı',
    ],
    'thanks' => [
        'home' => 'Ana Sayfaya Dön',
    ],
];
