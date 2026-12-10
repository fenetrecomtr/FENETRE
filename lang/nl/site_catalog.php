<?php

/*
| Genel site katalog görünümleri (fiyat sayfası, karşılaştırma, modül dizini, plan/modül profilleri): arayüz metinleri.
| Plan, modül ve özellik adları katalogdan gelir; burada yalnız bileşen etiketleri, dönem ekleri ve varsayılan başlıklar bulunur.
*/

return [
    /* Fiyat seçicisi (para birimi ve dönem; JavaScript'siz GET formu). */
    'controls' => [
        'label' => 'Prijsopties',
        'currency' => 'Valuta',
        'period' => 'Factureringsperiode',
        'apply' => 'Toepassen',
    ],

    /* Fiyat metinleri: dönem eki ve fiyatı olmayan plan için yönlendirme. */
    'price' => [
        'per' => [
            'monthly' => '/ maand',
            'yearly' => '/ jaar',
        ],
        'on_request' => 'Offerte aanvragen',
    ],

    /* Panelde fiyat dipnotu girilmediğinde gösterilen vergi notu (fiyatlar KDV hariç gösterilir). */
    'tax_note' => 'Prijzen zijn exclusief btw; de belasting wordt bij het afrekenen toegevoegd.',

    /* Yıllık ödemenin saklı fiyatlardan türetilen değeri: fiyatın altında ve dönem seçeneğinde. */
    'annual' => [
        'selected' => 'Komt neer op :monthly per maand · :saving voordeel per jaar',
        'offer' => 'Bij jaarbetaling :monthly per maand · :saving voordeel per jaar',
        'option' => ':period (tot :percent% voordeel)',
    ],

    'plan' => [
        'buy' => 'Nu kopen',
        'contact' => 'Contact opnemen',
        'details' => 'Meer informatie',
        'includes' => 'Inbegrepen modules',
        'trial' => '{1} :days dag gratis proberen|[2,*] :days dagen gratis proberen',
        'more_modules' => '{1} +:count extra module|[2,*] +:count extra modules',
        'core_label' => 'Inbegrepen in elke licentie',
        /* Her lisansa dahil çekirdek (modül değildir, ayrıca satılmaz). */
        'core' => [
            'sales' => 'Beheer van klanten, orders en facturen',
            'stock' => 'Voorraad, catalogus en basisfinanciën',
            'support' => 'Supporttickets en communicatie',
            'users' => 'Gebruikers, rollen en instellingen',
        ],
    ],

    /* Bloklarda başlık girilmediğinde kullanılan varsayılan başlıklar. */
    'plan_cards' => ['title' => 'Pakketten'],
    'pricing_table' => ['title' => 'Pakketten en prijzen'],
    'compare' => [
        'title' => 'Pakketten vergelijken',
        'empty_title' => 'Vergelijking nog niet beschikbaar',
        'empty_text' => 'De functievergelijking verschijnt op deze pagina zodra deze klaar is. De actuele prijzen van de pakketten vindt u op de prijzenpagina.',
        'empty_pricing' => 'Prijzen bekijken',
    ],
    'module_grid' => [
        'title' => 'Modules',
        'intro' => 'Elke extra module wordt afzonderlijk gelicentieerd bovenop de kern. Kies wat u nodig hebt; de details staan op de pagina van elke module.',
        'cta_title' => 'Weet u niet zeker welke modules u nodig hebt?',
        'cta_text' => 'Vertel hoe u werkt en we bepalen samen de juiste omvang.',
        'cta_button' => 'Neem contact op',
    ],

    'module' => [
        'contact_only' => 'Op aanvraag',
        'addon' => 'Extra module',
        'contact' => 'Contact opnemen',
        'see_plans' => 'Pakketten bekijken',
        'included_in' => 'Inbegrepen in deze pakketten',
        'status' => [
            'priced' => 'Beschikbaar als extra module',
            'addon' => 'Aangeboden als extra module',
            'contact' => 'Alleen op aanvraag beschikbaar',
        ],
    ],

    'subject' => [
        'plan' => 'Pakket',
        'module' => 'Module',
    ],

    'hub' => [
        'features_title' => 'Functies',
        'features_intro' => 'Pagina’s die elk onderdeel van het product uitgebreid beschrijven.',
    ],

    'profile' => [
        'features' => 'Belangrijkste functies',
        'summary_label' => 'Prijsoverzicht',
    ],
];
