<?php

return [

    'commands' => [
        'renewed' => 'Verlengingsronde voltooid: :invoiced facturen aangemaakt, :charged incasso’s gestart, :past_due abonnementen achterstallig, :ended abonnementen beëindigd, :trials proefperiodes verlopen.',
        'dunning' => 'Aanmaningsronde voltooid: :retried nieuwe pogingen, :notices laatste waarschuwingen, :suspended opschortingen, :cancelled opzeggingen.',
        'reminders' => ':count herinneringen verzonden.',
        'reconciled' => 'Afstemming voltooid: :synced betalingen bij de aanbieder opgevraagd, :fulfilled bestellingen opnieuw ingepland voor afhandeling, :refunds openstaande terugbetalingen opnieuw verstuurd.',
        'pruned' => 'De inhoud van :count betaalgebeurtenissen is gewist.',
    ],

    'config' => [
        'ok' => 'De betaalconfiguratie is geldig.',
        'unavailable' => 'De betaalmodule “:gateway” is in deze omgeving niet beschikbaar.',
        'missing' => 'Een vereiste instelling voor “:gateway” ontbreekt: :key',
        'turnstile_missing' => 'Botbeveiliging (Turnstile) is verplicht, maar de site- of geheime sleutel is niet ingesteld; het bestelformulier blijft gesloten.',
        'legal_missing' => 'Geen link “:document” voor taal :locale: publiceer de pagina in het paneel of stel het adres in de omgeving in.',
        'documents' => [
            'terms' => 'voorwaarden',
            'privacy' => 'privacy',
        ],
        'redirect_origin_missing' => 'De doorstuurbron van de betaalpagina van “:gateway” kan niet worden afgeleid; het beveiligingsbeleid zou de betaling blokkeren. Stel de doorstuurbron in.',
    ],

];
