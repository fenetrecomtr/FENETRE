<?php

/*
| Destek: gelen e-posta hattı ve ERP ucu metinleri.
*/

return [
    'empty_body' => '(De berichttekst is leeg)',
    'no_subject' => '(Geen onderwerp)',
    'erp_errors' => [
        'https_required' => 'Dit eindpunt is alleen beschikbaar via HTTPS.',
        'malformed_json' => 'De aanvraagbody moet een geldig JSON-object zijn.',
        'payload_too_large' => 'De aanvraagbody overschrijdt de toegestane grootte.',
        'unsupported_media_type' => 'De aanvraag moet als JSON worden verzonden (Content-Type: application/json).',
        'validation_failed' => 'Sommige velden in de aanvraag zijn ongeldig.',
        'license_not_entitled' => 'Deze licentie geeft geen recht op toegang tot support.',
        'request_rejected' => 'De aanvraag kon niet worden geaccepteerd.',
        'unavailable' => 'De helpdesk is tijdelijk niet beschikbaar. Probeer het later opnieuw.',
        'ticket_not_found' => 'Ticket niet gevonden.',
        'rate_limited' => 'Te veel aanvragen. Probeer het later opnieuw.',
    ],
    'notes' => [
        'unverified_sender' => 'Dit bericht leek een antwoord op ticket :ticket_no, maar de afzender kon niet worden geverifieerd als aanvrager of volger van dat ticket. Het is als nieuw ticket aangemaakt; voeg het indien nodig handmatig samen.',
        'attachments_rejected' => 'Sommige bijlagen hebben de beveiligingscontrole niet doorstaan en zijn niet opgeslagen:',
        'attachment_line' => '- :name (:reason)',
        'erp_diagnostics' => 'ERP-diagnose:',
    ],
    'attachment_reasons' => [
        'too_many' => 'maximaal aantal bijlagen overschreden',
        'total_too_large' => 'totale bijlagegrootte overschreden',
        'empty' => 'bestand is leeg',
        'too_large' => 'bestand is te groot',
        'blocked_extension' => 'uitvoerbaar of onveilig bestandstype',
        'extension_not_allowed' => 'bestandstype niet toegestaan',
        'mime_mismatch' => 'bestandsinhoud komt niet overeen met de extensie',
        'suspicious_content' => 'verdachte inhoud',
        'storage_failed' => 'bestand kon niet worden opgeslagen',
    ],
    'commands' => [
        'imap_disabled' => 'IMAP-polling is uitgeschakeld.',
        'polled' => ':count bericht verwerkt.|:count berichten verwerkt.',
        'queued' => ':count postvak in de wachtrij geplaatst voor polling.|:count postvakken in de wachtrij geplaatst voor polling.',
    ],
    'alerts' => [
        'mailbox_disabled' => [
            'title' => 'Postvak uitgeschakeld',
            'body' => 'Het postvak :mailbox is na herhaalde fouten uitgeschakeld; inkomende e-mail wordt niet meer gelezen. Laatste fout: :error',
        ],
        'mailbox_reset' => [
            'title' => 'Controlepunt van postvak gereset',
            'body' => 'De UIDVALIDITY van de map in :mailbox is gewijzigd; het postvak wordt opnieuw vanaf het begin gelezen en reeds verwerkte berichten worden als duplicaat overgeslagen.',
        ],
        'inbound_flood' => [
            'title' => 'Limiet voor binnenkomende e-mailvloed overschreden',
            'body' => 'Berichten van :sender naar :mailbox worden genegeerd vanwege de vloedlimiet. Het adres wordt mogelijk vervalst gebruikt.',
        ],
    ],
];
