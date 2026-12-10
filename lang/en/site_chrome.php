<?php

/*
| Genel site sayfa kabuğu metinleri: alt sekme çubuğu, arama düğmesi, duyuru bandı, onay (çerez) bandı, iletişim satırları ve
| başlangıç menüsü (`starter`, `starter_pages`). Sütun başlıkları ve telif varsayılanı `site.php` içindeki `chrome` grubundadır;
| dil önerisi metinleri `ds_navigation.php` içindeki `language_suggest` grubundadır.
*/

return [
    'tab_home' => 'Home',
    'tab_more' => 'More',

    /* Alt sekme çubuğunun sistem sayfası türüne göre kısa adları (dar hücreye tek satır sığar). */
    'tab_labels' => [
        'product_erp' => 'ERP',
        'product_crm' => 'CRM',
        'modules_index' => 'Modules',
        'pricing' => 'Pricing',
        'compare' => 'Compare',
        'blog_index' => 'Blog',
        'contact' => 'Contact',
        'about' => 'About',
        'faq' => 'FAQ',
    ],
    'search' => 'Search',
    'announcement' => [
        'label' => 'Announcement',
        'dismiss' => 'Dismiss Announcement',
    ],
    'consent' => [
        'preferences' => 'Cookie Preferences',
        'title' => 'Cookie Preferences',
        'description' => 'We use the cookies needed to run the site; other cookies are only enabled with your consent.',
        'accept' => 'Accept',
        'decline' => 'Decline',
        'policy' => 'Cookie Policy',
    ],
    'contact' => [
        'phone' => 'Phone',
        'email' => 'Email',
        'address' => 'Address',
    ],

    /* Boş üst menüye kurulan başlangıç ağacının etiketleri (`StarterMenu`). */
    'starter' => [
        'home' => 'Home',
        'company' => 'Company',
        'services' => 'Our Services',
        'products' => 'Products',
        'plans' => 'Plans',
        'erp' => 'ERP',
        'crm' => 'CRM',
        'erp_crm' => 'ERP/CRM',
        'talk' => 'Talk to Us',
        'references' => 'References',
        'projects' => 'Our Projects',
        'blog' => 'Blog',
        'contact' => 'Contact',
    ],

    /* Başlangıç ağacının açtığı boş taslak sayfalar. */
    'starter_pages' => [
        'references' => ['title' => 'References', 'slug' => 'references'],
        'projects' => ['title' => 'Our Projects', 'slug' => 'projects'],
    ],
];
