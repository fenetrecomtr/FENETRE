<?php

/*
| Genel site katalog görünümleri (fiyat sayfası, karşılaştırma, modül dizini, plan/modül profilleri): arayüz metinleri.
| Plan, modül ve özellik adları katalogdan gelir; burada yalnız bileşen etiketleri, dönem ekleri ve varsayılan başlıklar bulunur.
*/

return [
    /* Fiyat seçicisi (para birimi ve dönem; JavaScript'siz GET formu). */
    'controls' => [
        'label' => 'Pricing Options',
        'currency' => 'Currency',
        'period' => 'Billing Period',
        'apply' => 'Apply',
    ],

    /* Fiyat metinleri: dönem eki ve fiyatı olmayan plan için yönlendirme. */
    'price' => [
        'per' => [
            'monthly' => '/ month',
            'yearly' => '/ year',
        ],
        'on_request' => 'Request a Quote',
    ],

    /* Panelde fiyat dipnotu girilmediğinde gösterilen vergi notu (fiyatlar KDV hariç gösterilir). */
    'tax_note' => 'Prices exclude VAT; tax is added at checkout.',

    /* Yıllık ödemenin saklı fiyatlardan türetilen değeri: fiyatın altında ve dönem seçeneğinde. */
    'annual' => [
        'selected' => ':monthly per month equivalent · save :saving a year',
        'offer' => 'Pay yearly: :monthly per month · save :saving a year',
        'option' => ':period (save up to :percent%)',
    ],

    'plan' => [
        'buy' => 'Buy Now',
        'contact' => 'Contact Us',
        'details' => 'Learn More',
        'includes' => 'Included Modules',
        'trial' => ':days-day free trial',
        'more_modules' => '{1} +:count more module|[2,*] +:count more modules',
        'core_label' => 'Included in Every License',
        /* Her lisansa dahil çekirdek (modül değildir, ayrıca satılmaz). */
        'core' => [
            'sales' => 'Customer, order and invoice management',
            'stock' => 'Stock, catalog and core finance',
            'support' => 'Support tickets and communication',
            'users' => 'Users, roles and settings',
        ],
    ],

    /* Bloklarda başlık girilmediğinde kullanılan varsayılan başlıklar. */
    'plan_cards' => ['title' => 'Plans'],
    'pricing_table' => ['title' => 'Plans and Pricing'],
    'compare' => [
        'title' => 'Compare Plans',
        'empty_title' => 'Comparison Not Available Yet',
        'empty_text' => 'The feature comparison will appear on this page once it has been prepared. You can see current plan prices on the pricing page.',
        'empty_pricing' => 'View Pricing',
    ],
    'module_grid' => [
        'title' => 'Modules',
        'intro' => 'Each add-on module is licensed separately on top of the core. Pick what you need; the details are on each module’s page.',
        'cta_title' => 'Not Sure Which Modules You Need?',
        'cta_text' => 'Tell us how you work and we will work out the right scope together.',
        'cta_button' => 'Contact Us',
    ],

    'module' => [
        'contact_only' => 'On Request',
        'addon' => 'Add-On',
        'contact' => 'Contact Us',
        'see_plans' => 'View Plans',
        'included_in' => 'Included in These Plans',
        'status' => [
            'priced' => 'Available as an add-on',
            'addon' => 'Offered as an add-on',
            'contact' => 'Available on request only',
        ],
    ],

    'subject' => [
        'plan' => 'Plan',
        'module' => 'Module',
    ],

    'hub' => [
        'features_title' => 'Features',
        'features_intro' => 'Pages that describe each area of the product in detail.',
    ],

    'profile' => [
        'features' => 'Key Features',
        'summary_label' => 'Pricing Summary',
    ],
];
