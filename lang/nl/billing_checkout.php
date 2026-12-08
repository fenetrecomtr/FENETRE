<?php

/*
| Afrekenpagina's en klantportaal voor facturatie (openbaar oppervlak zonder account).
| Titels, knoppen en tabelkoppen met hoofdletters per woord; zinnen in normale schrijfwijze.
*/

return [
    'fields' => [
        'plan' => 'Abonnement',
        'period' => 'Factuurperiode',
        'currency' => 'Valuta',
        'coupon' => 'Kortingscode',
        'country' => 'Land',
        'name' => 'Naam of Bedrijf',
        'email' => 'E-mail',
        'tax_id' => 'Btw-nummer',
        'tax_office' => 'Belastingkantoor',
        'city' => 'Plaats',
        'postal_code' => 'Postcode',
        'address' => 'Adres',
        'accept_terms' => 'Voorwaarden',
    ],

    'errors' => [
        'rate_limited' => 'Te veel pogingen in korte tijd. Wacht even en probeer het opnieuw.',
        'too_many_failures' => 'Er zijn meerdere betaalpogingen achter elkaar mislukt. Probeer het om veiligheidsredenen later opnieuw.',
        'currency_unavailable' => 'Betalen in de gekozen valuta is momenteel niet mogelijk.',
        'gateway_unavailable' => 'De betaaldienstverlener is momenteel niet bereikbaar. Uw bestelling is bewaard; probeer het over enkele minuten opnieuw.',
        'already_paid' => 'Deze bestelling is al betaald.',
        'order_not_payable' => 'Deze bestelling kan niet worden betaald.',
        'order_expired' => 'Deze bestelling is verlopen. Plaats een nieuwe bestelling.',
        'busy' => 'Uw bestelling wordt verwerkt. Wacht enkele seconden zonder de pagina te sluiten.',
        'price_unavailable' => 'Het gekozen abonnement wordt niet verkocht in deze valuta en factuurperiode.',
        'price_changed' => 'De prijs is bijgewerkt. Controleer het nieuwe overzicht en bevestig uw bestelling opnieuw.',
        'tax_id_invalid' => 'Het ingevoerde btw-nummer is ongeldig.',
        'verification_failed' => 'De beveiligingscontrole kon niet worden voltooid. Verstuur het formulier opnieuw.',
        'plan_unavailable' => 'Het gekozen abonnement kan niet worden gekocht.',
    ],

    'access' => [
        'conflict' => 'Dit e-mailadres is al geregistreerd. Is het van u, stel dan via de verzonden link uw wachtwoord in en log in.',
    ],

    'mail' => [
        'profile_changed_subject' => 'Uw factuurgegevens zijn gewijzigd',
        'profile_changed_title' => 'Factuurgegevens gewijzigd',
        'profile_changed_intro' => 'Het factuur-e-mailadres of het btw-nummer van uw :brand-factuuraccount is zojuist gewijzigd.',
        'profile_changed_notice' => 'Hebt u deze wijziging zelf gedaan, dan kunt u deze e-mail negeren. Zo niet, neem dan direct contact met ons op zodat wij uw account kunnen beveiligen.',
    ],

    'portal' => [
        'cancel' => 'Abonnement Opzeggen',
        'cancel_note' => 'Reden van opzegging (optioneel)',
        'print' => 'Afdrukken / Opslaan als PDF',
        'flash' => [
            'cancelled' => 'Uw abonnement wordt aan het einde van de lopende periode opgezegd.',
            'resumed' => 'De opzegging is ongedaan gemaakt; uw abonnement wordt gewoon verlengd.',
            'plan_scheduled' => 'De wijziging van het abonnement gaat in aan het einde van de lopende periode.',
            'method_submitted' => 'Uw betaalmethode is doorgegeven. Ze verschijnt in de lijst zodra de aanbieder haar heeft bevestigd.',
            'profile_saved' => 'Uw factuurgegevens zijn bijgewerkt.',
        ],
        'errors' => [
            'cannot_resume' => 'De opzegging kan voor dit abonnement niet ongedaan worden gemaakt.',
            'plan_unavailable' => 'Overstappen op het gekozen abonnement is niet mogelijk.',
        ],
    ],

];
