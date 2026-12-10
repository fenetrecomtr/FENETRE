<?php

/*
| Genel site sayfa kabuğu metinleri: alt sekme çubuğu, arama düğmesi, duyuru bandı, onay (çerez) bandı, iletişim satırları ve
| başlangıç menüsü (`starter`, `starter_pages`). Sütun başlıkları ve telif varsayılanı `site.php` içindeki `chrome` grubundadır;
| dil önerisi metinleri `ds_navigation.php` içindeki `language_suggest` grubundadır.
*/

return [
    'tab_home' => 'Startseite',
    'tab_more' => 'Mehr',

    /* Alt sekme çubuğunun sistem sayfası türüne göre kısa adları (dar hücreye tek satır sığar). */
    'tab_labels' => [
        'product_erp' => 'ERP',
        'product_crm' => 'CRM',
        'modules_index' => 'Module',
        'pricing' => 'Preise',
        'compare' => 'Vergleich',
        'blog_index' => 'Blog',
        'contact' => 'Kontakt',
        'about' => 'Über uns',
        'faq' => 'FAQ',
    ],
    'search' => 'Suche',
    'announcement' => [
        'label' => 'Ankündigung',
        'dismiss' => 'Ankündigung schließen',
    ],
    'consent' => [
        'preferences' => 'Cookie-Einstellungen',
        'title' => 'Cookie-Einstellungen',
        'description' => 'Wir verwenden die für den Betrieb der Website notwendigen Cookies; weitere Cookies werden nur mit Ihrer Einwilligung aktiviert.',
        'accept' => 'Akzeptieren',
        'decline' => 'Ablehnen',
        'policy' => 'Cookie-Richtlinie',
    ],
    'contact' => [
        'phone' => 'Telefon',
        'email' => 'E-Mail',
        'address' => 'Adresse',
    ],

    /* Boş üst menüye kurulan başlangıç ağacının etiketleri (`StarterMenu`). */
    'starter' => [
        'home' => 'Startseite',
        'company' => 'Unternehmen',
        'services' => 'Leistungen',
        'products' => 'Produkte',
        'plans' => 'Tarife',
        'erp' => 'ERP',
        'crm' => 'CRM',
        'erp_crm' => 'ERP/CRM',
        'talk' => 'Sprechen Sie mit uns',
        'references' => 'Referenzen',
        'projects' => 'Projekte',
        'blog' => 'Blog',
        'contact' => 'Kontakt',
    ],

    /* Başlangıç ağacının açtığı boş taslak sayfalar. */
    'starter_pages' => [
        'references' => ['title' => 'Referenzen', 'slug' => 'referenzen'],
        'projects' => ['title' => 'Projekte', 'slug' => 'projekte'],
    ],
];
