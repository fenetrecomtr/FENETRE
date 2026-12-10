<?php

/*
| Genel site işletimi: zamanlanmış yayın, form bildirimi (e-posta + panel) ve bakım komutları.
*/

return [
    'commands' => [
        'published' => ':published içerik yayımlandı, :failed başarısız.',
        'pruned' => ':forms form kaydı ve :hits 404 sayacı satırı silindi.',
        'pruned_cache' => ':files sayfa önbelleği dosyası ve :rows süresi dolmuş önbellek satırı silindi.',
    ],
    'scheduled_failed' => [
        'title' => 'Zamanlanmış Yayın Başarısız',
        'body' => '“:title” zamanında yayımlanamadı: :reason',
    ],
    'mail' => [
        'subject' => '[:brand] Yeni :form kaydı',
        'title' => 'Yeni :form Kaydı',
        'field' => 'Alan',
        'value' => 'Değer',
        'reference' => 'Kayıt numarası: :reference',
        'intro' => 'Sitenizden yeni bir :form kaydı alındı.',
        'fields' => [
            'name' => 'Ad Soyad',
            'email' => 'E-posta',
            'phone' => 'Telefon',
            'company' => 'Şirket',
            'subject' => 'Konu',
            'received' => 'Alınma Zamanı',
            'language' => 'Dil',
            'source' => 'Kaynak Sayfa',
        ],
        'sections' => [
            'details' => 'Kayıt Bilgileri',
            'message' => 'Mesaj',
        ],
        'open' => 'Panelde Görüntüle',
        'reply_hint' => 'Bu e-postayı yanıtladığınızda yanıtınız doğrudan gönderene iletilir.',
        'notice' => 'Bu ileti, sitenizin form bildirim ayarlarına göre gönderildi.',
    ],
    'panel' => [
        'title' => 'Yeni :form Kaydı',
        'body' => 'Kayıt numarası: :reference',
    ],
    'audit_links' => [
        'clean' => 'Kırık site içi bağlantı yok.',
        'found' => ':count kırık site içi bağlantı bulundu.',
        'content' => 'İçerik',
        'locale' => 'Dil',
        'link' => 'Bağlantı',
        'notification_title' => 'Kırık site içi bağlantılar bulundu',
        'notification_body' => 'Haftalık denetim :count kırık site içi bağlantı buldu; ayrıntılar için `site:audit-links` komutunu çalıştırın.',
    ],
];
