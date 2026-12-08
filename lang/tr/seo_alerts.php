<?php

return [
    'validation' => [
        'jsonld_context' => 'Yapısal veri: @context yalnızca schema.org olabilir.',
        'contact_invalid' => 'İletişim (Contact) değeri geçerli bir e-posta, telefon veya https adresi olmalı; satır sonu ve boşluk içeremez.',
    ],
    'security_expiry' => [
        'soon' => [
            'title' => 'security.txt Süresi Dolmak Üzere',
            'body' => 'security.txt dosyasının geçerlilik süresi :date tarihinde doluyor. Dosyanın yayında kalması için SEO Ayarları sayfasından yenileyin.',
        ],
        'expired' => [
            'title' => 'security.txt Süresi Doldu',
            'body' => 'security.txt dosyasının geçerlilik süresi :date tarihinde doldu; dosya artık yayımlanmıyor. SEO Ayarları sayfasından yeni bir tarih girin.',
        ],
    ],
    'command' => [
        'disabled' => 'security.txt etkin değil; denetlenecek bir şey yok.',
        'ok' => 'security.txt geçerlilik süresi yeterli.',
        'notified_soon' => 'security.txt süresi dolmak üzere; :count yöneticiye bildirim gönderildi.',
        'notified_expired' => 'security.txt süresi dolmuş; :count yöneticiye bildirim gönderildi.',
    ],
];
