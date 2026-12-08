<?php

/*
| Pagina’s van het bestelproces: bestelformulier, betaallink en resultaatpagina’s (openbaar oppervlak zonder aanmelding).
| Veldlabels, validatienamen en foutmeldingen staan in `billing_checkout.php`.
| Nederlandse schrijfwijze: koppen en knoppen als zin, alleen eigennamen met hoofdletter.
*/

return [
    'page' => [
        'checkout' => [
            'title' => 'Afrekenen',
            'description' => 'Kies uw pakket, vul uw factuurgegevens in en rond de bestelling af op de beveiligde betaalpagina.',
        ],
        'pay' => [
            'title' => 'Bestelling betalen',
            'description' => 'Controleer het overzicht van uw bestelling en ga verder naar de beveiligde betaalpagina.',
        ],
    ],

    'sections' => [
        'plan' => 'Pakket en factuurperiode',
        'plan_description' => 'Kies het pakket, de factuurperiode en de valuta die u wilt afnemen.',
        'invoice' => 'Factuurgegevens',
        'invoice_description' => 'Uw factuur wordt op basis van deze gegevens opgesteld; de betaallink en de licentiegegevens gaan naar uw e-mailadres.',
        'coupon' => 'Kortingscode',
        'summary' => 'Besteloverzicht',
        'order' => 'Bestelgegevens',
    ],

    'fields' => [
        'modules' => 'Extra modules',
        'invoice_type' => 'Factuursoort',
    ],

    'kinds' => [
        'individual' => 'Particulier',
        'corporate' => 'Zakelijk',
    ],

    'help' => [
        'text' => 'Hulp nodig? Schrijf ons op',
        'email' => 'De factuur en de betaallink worden naar dit adres gestuurd.',
        'tax_id' => 'Het belastingnummer komt op de factuur te staan. Bij bedrijven in de EU wordt het btw-nummer gecontroleerd.',
    ],

    'actions' => [
        'new_order' => 'Nieuwe bestelling plaatsen',
        'update_summary' => 'Overzicht bijwerken',
        'apply_coupon' => 'Kortingscode toepassen',
        'continue_payment' => 'Doorgaan naar betaling',
        'pay' => 'Nu betalen',
        'retry' => 'Betaling opnieuw proberen',
        'open_portal' => 'Naar Klantenomgeving',
        'download_invoice' => 'Factuur downloaden',
    ],

    'consent' => [
        'label' => 'Ik heb de :terms en het :privacy gelezen en ga ermee akkoord.',
        'terms' => 'verkoopvoorwaarden',
        'privacy' => 'privacybeleid',
        'plain' => 'Ik heb de verkoopvoorwaarden en het privacybeleid gelezen en ga ermee akkoord.',
    ],

    'security' => [
        'closed' => 'Het bestelformulier is gesloten omdat de beveiligingscontrole momenteel niet kan worden uitgevoerd. Probeer het later opnieuw.',
        'captcha_noscript' => 'Voor de beveiligingscontrole is JavaScript vereist.',
        'trap' => 'Laat dit veld leeg',
    ],

    'errors' => [
        'summary_title' => 'Corrigeer de volgende gegevens.',
    ],

    'empty' => [
        'title' => 'Geen pakketten beschikbaar',
        'description' => 'Probeer het later opnieuw of neem contact met ons op.',
        'pricing' => 'Prijzen Bekijken',
        'contact' => 'Neem Contact Op',
    ],

    'summary' => [
        'subtotal' => 'Subtotaal',
        'discount' => 'Korting',
        'discount_coupon' => 'Korting (:code)',
        'tax' => 'Btw (:rate%)',
        'total' => 'Totaal',
        'coupon_applied' => 'Kortingscode toegepast: :code',
        'empty' => 'Kies een pakket, factuurperiode en valuta om het overzicht te zien.',
        'secure_note' => 'De betaling verloopt via de beveiligde pagina van de betaalprovider; wij slaan uw kaartgegevens niet op.',
        'stale' => 'Het overzicht kon niet worden bijgewerkt. De onderstaande bedragen zijn mogelijk niet actueel; werk het overzicht opnieuw bij voordat u verdergaat naar de betaling.',
        'not_current' => 'Niet Actueel',
    ],

    'order' => [
        'number' => 'Bestelnummer',
        'date' => 'Besteldatum',
        'buyer' => 'Koper',
        'email' => 'E-mail',
    ],

    'pay' => [
        'valid_until' => 'Deze link is geldig tot :date.',
        'reasons' => [
            'paid' => 'Deze bestelling is al betaald.',
            'cancelled' => 'Deze bestelling is geannuleerd en kan niet worden betaald.',
            'expired' => 'Deze bestelling is verlopen. U kunt een nieuwe bestelling plaatsen.',
        ],
    ],

    'result' => [
        'refreshing' => 'Wachten op het resultaat. Deze pagina ververst zichzelf om de paar seconden.',
        'delayed' => 'Het resultaat duurt langer dan verwacht. Wij laten het u per e-mail weten; u kunt deze pagina sluiten.',
        'success' => [
            'title' => 'Betaling ontvangen',
            'badge' => 'Geslaagd',
            'description' => 'Uw bestelling is voltooid. Uw factuur en licentiegegevens vindt u hieronder en in uw e-mail.',
        ],
        'activating' => [
            'title' => 'Uw account wordt ingericht',
            'badge' => 'In behandeling',
            'description' => 'Uw betaling is ontvangen. Uw licentie en factuur zijn over enkele seconden gereed.',
        ],
        'processing' => [
            'title' => 'Betaling wordt bevestigd',
            'badge' => 'In afwachting',
            'description' => 'Uw betaalprovider bevestigt de transactie. Houd deze pagina geopend.',
        ],
        'failed' => [
            'title' => 'Betaling niet voltooid',
            'badge' => 'Mislukt',
            'description' => 'De betaling kon niet worden uitgevoerd. U kunt het opnieuw proberen met dezelfde bestelling of een andere betaalmethode kiezen.',
        ],
        'incomplete' => [
            'title' => 'Betaling onvolledig',
            'badge' => 'Onvolledig',
            'description' => 'U hebt de betaalpagina verlaten voordat de betaling was afgerond. Uw bestelling is bewaard; u kunt de betaling met dezelfde bestelling opnieuw proberen.',
        ],
        'abandoned' => [
            'title' => 'Betaling geannuleerd',
            'badge' => 'Geannuleerd',
            'description' => 'Er is geen betaling gedaan. Uw bestelling is bewaard; u kunt de betaling hervatten wanneer u wilt.',
        ],
        'expired' => [
            'title' => 'Bestelling verlopen',
            'badge' => 'Verlopen',
            'description' => 'De betaaltermijn van deze bestelling is verstreken. U kunt een nieuwe bestelling plaatsen om verder te gaan.',
        ],
        'cancelled' => [
            'title' => 'Bestelling geannuleerd',
            'badge' => 'Geannuleerd',
            'description' => 'Deze bestelling is geannuleerd. U kunt desgewenst een nieuwe bestelling plaatsen.',
        ],
        'review' => [
            'title' => 'Betaling wordt gecontroleerd',
            'badge' => 'In controle',
            'description' => 'Ons team controleert de betaling. Het resultaat laten wij u per e-mail weten.',
        ],
    ],

    'next' => [
        'title' => 'Volgende stappen',
        'license_key' => 'Licentiesleutel',
        'license_key_note' => 'Deze sleutel wordt slechts één keer getoond. Bewaar hem nu op een veilige plek.',
        'license_emailed' => 'Uw licentiesleutel is verzonden naar :email.',
        'invoice' => 'Uw factuur is uitgegeven onder nummer :number.',
        'invoice_pending' => 'Uw factuur wordt voorbereid en naar :email gestuurd.',
        'portal' => 'Facturen, abonnement en licenties beheert u in de klantenomgeving.',
    ],

    'link_invalid' => [
        'title' => 'Ongeldige link',
        'description' => 'Deze betaallink is ongeldig of verlopen.',
        'empty_title' => 'Deze link kan niet worden geopend',
        'empty_description' => 'Uit veiligheidsoverwegingen zijn betaallinks beperkt geldig. U kunt een nieuwe bestelling plaatsen of contact met ons opnemen.',
    ],
];
