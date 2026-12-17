<?php

/*
| Genel site formları: alan etiketleri, doğrulama ve hata iletileri. İçerik (sayfa/yazı) çevirileri veritabanındadır.
*/

return [
    'forms' => [
        'fields' => [
            'name' => 'Ad Soyad',
            'email' => 'E-posta',
            'phone' => 'Telefon',
            'company' => 'Firma / Şirket',
            'subject' => 'Konu',
            'message' => 'Mesajınız',
            'consent' => 'Onay',
        ],
        'errors' => [
            'token' => 'Formun süresi doldu ya da doğrulanamadı. Lütfen sayfayı yenileyip tekrar deneyin.',
            'captcha' => 'Bot doğrulaması başarısız oldu. Lütfen sayfayı yenileyip yeniden deneyin.',
            'rate_limited' => 'Kısa sürede çok fazla gönderim yapıldı. Lütfen biraz bekleyip tekrar deneyin.',
        ],
        'validation' => [
            'required' => ':attribute alanı zorunludur.',
            'email' => 'Geçerli bir e-posta adresi girin.',
            'max' => ':attribute en fazla :max karakter olabilir.',
            'min' => ':attribute en az :min karakter olmalıdır.',
            'accepted' => 'Devam etmek için onay vermelisiniz.',
            'phone' => 'Ülke koduyla birlikte geçerli bir telefon numarası girin (örn. +90 …).',
        ],
    ],
];
