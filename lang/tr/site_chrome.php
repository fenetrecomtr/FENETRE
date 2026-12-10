<?php

/*
| Genel site sayfa kabuğu metinleri: alt sekme çubuğu, arama düğmesi, duyuru bandı, onay (çerez) bandı, iletişim satırları ve
| başlangıç menüsü (`starter`, `starter_pages`). Sütun başlıkları ve telif varsayılanı `site.php` içindeki `chrome` grubundadır;
| dil önerisi metinleri `ds_navigation.php` içindeki `language_suggest` grubundadır.
*/

return [
    'tab_home' => 'Ana Sayfa',
    'tab_more' => 'Diğer',

    /* Alt sekme çubuğunun sistem sayfası türüne göre kısa adları (dar hücreye tek satır sığar). */
    'tab_labels' => [
        'product_erp' => 'ERP',
        'product_crm' => 'CRM',
        'modules_index' => 'Modüller',
        'pricing' => 'Fiyatlar',
        'compare' => 'Kıyasla',
        'blog_index' => 'Blog',
        'contact' => 'İletişim',
        'about' => 'Kurumsal',
        'faq' => 'SSS',
    ],
    'search' => 'Ara',
    'announcement' => [
        'label' => 'Duyuru',
        'dismiss' => 'Duyuruyu Kapat',
    ],
    'consent' => [
        'preferences' => 'Çerez Tercihleri',
        'title' => 'Çerez Tercihleri',
        'description' => 'Siteyi çalıştırmak için gerekli çerezleri kullanırız; diğer çerezler yalnızca onayınızla etkinleşir.',
        'accept' => 'Kabul Et',
        'decline' => 'Reddet',
        'policy' => 'Çerez Politikası',
    ],
    'contact' => [
        'phone' => 'Telefon',
        'email' => 'E-posta',
        'address' => 'Adres',
    ],

    /* Boş üst menüye kurulan başlangıç ağacının etiketleri (`StarterMenu`). */
    'starter' => [
        'home' => 'Ana Sayfa',
        'company' => 'Kurumsal',
        'services' => 'Hizmetlerimiz',
        'products' => 'Ürünler',
        'plans' => 'Planlar',
        'erp' => 'ERP',
        'crm' => 'CRM',
        'erp_crm' => 'ERP/CRM',
        'talk' => 'Bizimle Görüşün',
        'references' => 'Referanslarımız',
        'projects' => 'Projelerimiz',
        'blog' => 'Blog',
        'contact' => 'İletişim',
    ],

    /* Başlangıç ağacının açtığı boş taslak sayfalar. */
    'starter_pages' => [
        'references' => ['title' => 'Referanslarımız', 'slug' => 'referanslarimiz'],
        'projects' => ['title' => 'Projelerimiz', 'slug' => 'projelerimiz'],
    ],
];
