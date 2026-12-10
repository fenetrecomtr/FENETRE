<?php

/*
| Afrekenpagina's en klantportaal voor facturatie (openbaar oppervlak zonder account).
| Titels, knoppen en tabelkoppen met in zinsschrijfwijze (alleen de eerste letter en eigennamen met hoofdletter).
*/

return [
    'fields' => [
        'plan' => 'Pakket',
        'period' => 'Factuurperiode',
        'currency' => 'Valuta',
        'coupon' => 'Kortingscode',
        'country' => 'Land',
        'name' => 'Naam of bedrijf',
        'email' => 'E-mail',
        'tax_id' => 'Belastingnummer',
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
        'price_unavailable' => 'Het gekozen pakket wordt niet verkocht in deze valuta en factuurperiode.',
        'price_changed' => 'De prijs is bijgewerkt. Controleer het nieuwe overzicht en bevestig uw bestelling opnieuw.',
        'tax_id_invalid' => 'Het ingevoerde belastingnummer is ongeldig.',
        'verification_failed' => 'De beveiligingscontrole kon niet worden voltooid. Verstuur het formulier opnieuw.',
        'plan_unavailable' => 'Het gekozen pakket kan niet worden gekocht.',
    ],

    'access' => [
        'conflict' => 'Dit e-mailadres is al geregistreerd. Is het van u, stel dan via de verzonden link uw wachtwoord in en log in.',
    ],

];
