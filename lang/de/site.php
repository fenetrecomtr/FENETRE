<?php

/*
| Genel site: yol ara kelimeleri (kategori/etiket/yazar) ve sistem sayfası tohum adresleri.
*/

return [
    'segments' => [
        'category' => 'kategorie',
        'tag' => 'schlagwort',
        'author' => 'autor',
    ],
    'system_slugs' => [
        'home' => 'startseite',
        'pricing' => 'preise',
        'compare' => 'tarifvergleich',
        'product_erp' => 'erp',
        'product_crm' => 'crm',
        'modules_index' => 'module',
        'blog_index' => 'blog',
        'contact' => 'kontakt',
        'faq' => 'haeufige-fragen',
        'about' => 'ueber-uns',
        'privacy' => 'datenschutz',
        'terms' => 'nutzungsbedingungen',
        'cookies' => 'cookie-richtlinie',
        'kvkk' => 'kvkk',
        'impressum' => 'impressum',
        'search' => 'search',
        'not_found' => 'not-found',
    ],

    /* Sayfa kabuğu (üst bar, alt bilgi): panelden girilmemiş değerlerin varsayılan metinleri. */
    'chrome' => [
        'footer_product' => 'Produkt',
        'footer_company' => 'Unternehmen',
        'customer_area' => 'Kundenbereich',
        'copyright_default' => '© :year :site. Alle Rechte vorbehalten.',
    ],

    /* Artisan komutları (`site:warm`, `site:starter-menu`). */
    'commands' => [
        'warm_invalid_locale' => 'Nicht unterstützte Sprache: :locale',
        'warm_disabled' => 'Der Seiten-Cache ist deaktiviert; es gibt nichts aufzuwärmen.',
        'warmed' => 'Seiten-Cache aufgewärmt: :warmed Seiten erfolgreich, :failed Seiten fehlgeschlagen.',
        'starter_menu_filled' => 'Das Hauptmenü enthält bereits Einträge; das Startmenü wurde nicht angelegt und nichts geändert.',
        'starter_menu_dry' => 'Das Hauptmenü ist leer. Führen Sie den Befehl mit --apply aus, um das Startmenü anzulegen.',
        'starter_menu_unavailable' => 'Das Startmenü konnte nicht angelegt werden: Zuerst Systemseiten und Menüpositionen anlegen.',
        'starter_menu_installed' => 'Startmenü angelegt: :count Eintrag hinzugefügt.|Startmenü angelegt: :count Einträge hinzugefügt.',
    ],
];
