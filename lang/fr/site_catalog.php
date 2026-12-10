<?php

/*
| Genel site katalog görünümleri (fiyat sayfası, karşılaştırma, modül dizini, plan/modül profilleri): arayüz metinleri.
| Plan, modül ve özellik adları katalogdan gelir; burada yalnız bileşen etiketleri, dönem ekleri ve varsayılan başlıklar bulunur.
*/

return [
    /* Fiyat seçicisi (para birimi ve dönem; JavaScript'siz GET formu). */
    'controls' => [
        'label' => 'Options de tarification',
        'currency' => 'Devise',
        'period' => 'Période de facturation',
        'apply' => 'Appliquer',
    ],

    /* Fiyat metinleri: dönem eki ve fiyatı olmayan plan için yönlendirme. */
    'price' => [
        'per' => [
            'monthly' => '/ mois',
            'yearly' => '/ an',
        ],
        'on_request' => 'Demander un devis',
    ],

    /* Panelde fiyat dipnotu girilmediğinde gösterilen vergi notu (fiyatlar KDV hariç gösterilir). */
    'tax_note' => 'Les prix s’entendent hors TVA ; la taxe est ajoutée au moment du paiement.',

    /* Yıllık ödemenin saklı fiyatlardan türetilen değeri: fiyatın altında ve dönem seçeneğinde. */
    'annual' => [
        'selected' => 'Soit :monthly par mois · :saving d’économie par an',
        'offer' => 'En paiement annuel : :monthly par mois · :saving d’économie par an',
        'option' => ':period (jusqu’à :percent % d’économie)',
    ],

    'plan' => [
        'buy' => 'Acheter',
        'contact' => 'Nous contacter',
        'details' => 'En savoir plus',
        'includes' => 'Modules inclus',
        'trial' => '{1} Essai gratuit de :days jour|[2,*] Essai gratuit de :days jours',
        'more_modules' => '{1} +:count autre module|[2,*] +:count autres modules',
        'core_label' => 'Inclus dans chaque licence',
        /* Her lisansa dahil çekirdek (modül değildir, ayrıca satılmaz). */
        'core' => [
            'sales' => 'Gestion des clients, commandes et factures',
            'stock' => 'Stock, catalogue et finances de base',
            'support' => 'Tickets d’assistance et communication',
            'users' => 'Utilisateurs, rôles et paramètres',
        ],
    ],

    /* Bloklarda başlık girilmediğinde kullanılan varsayılan başlıklar. */
    'plan_cards' => ['title' => 'Offres'],
    'pricing_table' => ['title' => 'Offres et tarifs'],
    'compare' => [
        'title' => 'Comparer les offres',
        'empty_title' => 'Comparatif pas encore disponible',
        'empty_text' => 'Le comparatif des fonctionnalités apparaîtra sur cette page dès qu’il sera prêt. Vous trouverez les prix actuels des offres sur la page des tarifs.',
        'empty_pricing' => 'Voir les tarifs',
    ],
    'module_grid' => [
        'title' => 'Modules',
        'intro' => 'Chaque module complémentaire est concédé sous licence séparément, en plus du noyau. Choisissez ce qu’il vous faut ; les détails figurent sur la page de chaque module.',
        'cta_title' => 'Vous hésitez sur les modules nécessaires ?',
        'cta_text' => 'Décrivez votre façon de travailler et nous définirons ensemble le bon périmètre.',
        'cta_button' => 'Nous contacter',
    ],

    'module' => [
        'contact_only' => 'Sur demande',
        'addon' => 'Module complémentaire',
        'contact' => 'Nous contacter',
        'see_plans' => 'Voir les offres',
        'included_in' => 'Inclus dans ces offres',
        'status' => [
            'priced' => 'Disponible en module complémentaire',
            'addon' => 'Proposé en module complémentaire',
            'contact' => 'Disponible uniquement sur demande',
        ],
    ],

    'subject' => [
        'plan' => 'Offre',
        'module' => 'Module',
    ],

    'hub' => [
        'features_title' => 'Fonctionnalités',
        'features_intro' => 'Des pages qui décrivent chaque domaine du produit en détail.',
    ],

    'profile' => [
        'features' => 'Fonctionnalités clés',
        'summary_label' => 'Récapitulatif des tarifs',
    ],
];
