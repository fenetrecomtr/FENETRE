<?php

/*
| Genel site katalog görünümleri (fiyat sayfası, karşılaştırma, modül dizini, plan/modül profilleri): arayüz metinleri.
| Plan, modül ve özellik adları katalogdan gelir; burada yalnız bileşen etiketleri, dönem ekleri ve varsayılan başlıklar bulunur.
*/

return [
    /* Fiyat seçicisi (para birimi ve dönem; JavaScript'siz GET formu). */
    'controls' => [
        'label' => 'Preisoptionen',
        'currency' => 'Währung',
        'period' => 'Abrechnungszeitraum',
        'apply' => 'Anwenden',
    ],

    /* Fiyat metinleri: dönem eki ve fiyatı olmayan plan için yönlendirme. */
    'price' => [
        'per' => [
            'monthly' => '/ Monat',
            'yearly' => '/ Jahr',
        ],
        'on_request' => 'Angebot anfordern',
    ],

    /* Panelde fiyat dipnotu girilmediğinde gösterilen vergi notu (fiyatlar KDV hariç gösterilir). */
    'tax_note' => 'Alle Preise verstehen sich zuzüglich Mehrwertsteuer; die Steuer wird beim Bezahlen hinzugefügt.',

    /* Yıllık ödemenin saklı fiyatlardan türetilen değeri: fiyatın altında ve dönem seçeneğinde. */
    'annual' => [
        'selected' => 'Entspricht :monthly pro Monat · :saving Ersparnis im Jahr',
        'offer' => 'Bei Jahreszahlung :monthly pro Monat · :saving Ersparnis im Jahr',
        'option' => ':period (bis zu :percent % sparen)',
    ],

    'plan' => [
        'buy' => 'Jetzt kaufen',
        'contact' => 'Kontakt aufnehmen',
        'details' => 'Mehr erfahren',
        'includes' => 'Enthaltene Module',
        'trial' => '{1} :days Tag kostenlos testen|[2,*] :days Tage kostenlos testen',
        'more_modules' => '{1} +:count weiteres Modul|[2,*] +:count weitere Module',
        'core_label' => 'In jeder Lizenz enthalten',
        /* Her lisansa dahil çekirdek (modül değildir, ayrıca satılmaz). */
        'core' => [
            'sales' => 'Kunden-, Auftrags- und Rechnungsverwaltung',
            'stock' => 'Lager, Katalog und Basisfinanzen',
            'support' => 'Supportanfragen und Kommunikation',
            'users' => 'Benutzer, Rollen und Einstellungen',
        ],
    ],

    /* Bloklarda başlık girilmediğinde kullanılan varsayılan başlıklar. */
    'plan_cards' => ['title' => 'Tarife'],
    'pricing_table' => ['title' => 'Tarife und Preise'],
    'compare' => [
        'title' => 'Tarife vergleichen',
        'empty_title' => 'Vergleich noch nicht verfügbar',
        'empty_text' => 'Der Funktionsvergleich erscheint auf dieser Seite, sobald er vorbereitet ist. Die aktuellen Preise der Tarife finden Sie auf der Preisseite.',
        'empty_pricing' => 'Preise ansehen',
    ],
    'module_grid' => [
        'title' => 'Module',
        'intro' => 'Jedes Zusatzmodul wird einzeln zusätzlich zum Kern lizenziert. Wählen Sie, was Sie brauchen; die Einzelheiten stehen auf der Seite des jeweiligen Moduls.',
        'cta_title' => 'Nicht sicher, welche Module Sie brauchen?',
        'cta_text' => 'Beschreiben Sie Ihre Abläufe, und wir bestimmen gemeinsam den passenden Umfang.',
        'cta_button' => 'Kontakt aufnehmen',
    ],

    'module' => [
        'contact_only' => 'Auf Anfrage',
        'addon' => 'Zusatzmodul',
        'contact' => 'Kontakt aufnehmen',
        'see_plans' => 'Tarife ansehen',
        'included_in' => 'Enthalten in diesen Tarifen',
        'status' => [
            'priced' => 'Als Zusatzmodul erhältlich',
            'addon' => 'Als Zusatzmodul verfügbar',
            'contact' => 'Nur auf Anfrage erhältlich',
        ],
    ],

    'subject' => [
        'plan' => 'Tarif',
        'module' => 'Modul',
    ],

    'hub' => [
        'features_title' => 'Funktionen',
        'features_intro' => 'Seiten, die jeden Bereich des Produkts im Detail beschreiben.',
    ],

    'profile' => [
        'features' => 'Wichtige Funktionen',
        'summary_label' => 'Preisübersicht',
    ],
];
