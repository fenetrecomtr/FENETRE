<?php

/*
| Lisans sunucusu: enum etiketleri, API hata iletileri ve imza anahtarı komut metinleri.
*/

return [
    'statuses' => [
        'active' => 'Actief',
        'suspended' => 'Opgeschort',
        'revoked' => 'Ingetrokken',
    ],
    'verdicts' => [
        'active' => 'Actief',
        'invalid' => 'Ongeldig',
        'expired' => 'Verlopen',
        'domain_mismatch' => 'Domein komt niet overeen',
        'suspended' => 'Opgeschort',
    ],
    'activation_statuses' => [
        'active' => 'Gekoppeld',
        'released' => 'Vrijgegeven',
    ],
    'grant_effects' => [
        'grant' => 'Toevoegen',
        'deny' => 'Intrekken',
    ],
    'request_statuses' => [
        'open' => 'Open',
        'in_progress' => 'In behandeling',
        'granted' => 'Toegekend',
        'declined' => 'Afgewezen',
        'cancelled' => 'Geannuleerd',
    ],
    'release_statuses' => [
        'processing' => 'Wordt verwerkt',
        'failed' => 'Mislukt',
        'draft' => 'Concept',
        'published' => 'Gepubliceerd',
        'withdrawn' => 'Ingetrokken',
    ],
    'endpoints' => [
        'activate' => 'Activering',
        'check' => 'Controle',
        'module/request' => 'Module-aanvraag',
        'update/check' => 'Updatecontrole',
        'update/download' => 'Update-download',
        'update/package' => 'Pakketdownload',
    ],
    'outcomes' => [
        'active' => 'Actief',
        'invalid' => 'Ongeldig',
        'expired' => 'Verlopen',
        'suspended' => 'Opgeschort',
        'domain_mismatch' => 'Domein komt niet overeen',
        'validation_failed' => 'Validatie mislukt',
        'rate_limited' => 'Snelheidslimiet bereikt',
        'signing_unavailable' => 'Ondertekening niet beschikbaar',
        'link_invalid' => 'Ongeldige link',
        'not_found' => 'Niet gevonden',
        'error' => 'Fout',
    ],
    'key_statuses' => [
        'next' => 'Volgende',
        'active' => 'Actief',
        'retired' => 'Buiten gebruik',
    ],
    'reasons' => [
        'sharing_detected' => 'Automatisch opgeschort wegens vermoeden van licentiedeling.',
    ],
    'errors' => [
        'malformed_json' => 'De aanvraagbody is geen geldig JSON-object.',
        'payload_too_large' => 'De aanvraagbody is te groot.',
        'unsupported_media_type' => 'Het inhoudstype moet JSON zijn.',
        'validation_failed' => 'De aanvraagvelden zijn ongeldig.',
        'rate_limited' => 'Te veel aanvragen. Probeer het later opnieuw.',
        'method_not_allowed' => 'Dit eindpunt accepteert alleen POST.',
        'signing_unavailable' => 'De ondertekeningsdienst is momenteel niet beschikbaar.',
        'server_error' => 'Er is een onverwachte serverfout opgetreden.',
        'invalid_download_link' => 'De downloadlink is ongeldig of verlopen.',
        'not_found' => 'De gevraagde bron is niet gevonden.',
    ],
    'keys' => [
        'generated' => 'Ondertekeningssleutel aangemaakt: :kid (status: :status).',
        'fingerprint' => 'Vingerafdruk (SHA-256): :fingerprint',
        'healthy' => 'De ondertekeningssleutels zijn in orde.',
        'columns' => [
            'key' => 'Sleutel',
            'issue' => 'Probleem',
        ],
        'issues' => [
            'directory_unsafe' => 'De sleutelmap is onveilig: het moet een absoluut pad buiten de projectmap zijn.',
            'directory_missing' => 'De sleutelmap bestaat niet.',
            'directory_permissions' => 'De rechten van de sleutelmap zijn te ruim (alleen eigenaar, 0700).',
            'no_active_key' => 'Er is geen actieve ondertekeningssleutel.',
            'file_missing' => 'Het bestand met de privésleutel ontbreekt of is onleesbaar.',
            'file_permissions' => 'De rechten van het privésleutelbestand zijn te ruim (alleen eigenaar leestoegang, 0400).',
            'file_unreadable' => 'De privésleutel kan niet worden geladen (beschadigd bestand of verkeerde wachtzin).',
            'fingerprint_mismatch' => 'De privésleutel komt niet overeen met de opgeslagen publieke sleutel.',
        ],
        'errors' => [
            'invalid_kid' => 'De sleutel-id mag alleen kleine letters, cijfers en koppeltekens bevatten (maximaal 32 tekens).',
            'bits_too_small' => 'De RSA-sleutellengte moet minstens :bits bits zijn.',
            'min_client_version_required' => '--min-client-version (X.Y.Z) is verplicht bij --next.',
            'active_exists' => 'Er bestaat al een actieve sleutel; gebruik --next voor rotatie.',
            'kid_taken' => 'Deze sleutel-id is al in gebruik.',
            'file_exists' => 'Voor deze id bestaat al een sleutelbestand; het wordt niet overschreven.',
            'directory_not_configured' => 'De sleutelmap is niet geconfigureerd (LICENSE_SIGNING_KEYS_DIRECTORY).',
            'directory_unsafe' => 'De sleutelmap moet een absoluut pad buiten de projectmap zijn (inclusief storage en public).',
            'generation_failed' => 'Het sleutelpaar kon niet worden aangemaakt.',
            'write_failed' => 'Het bestand met de privésleutel kon niet worden geschreven.',
            'not_next' => 'Alleen een „volgende” sleutel kan worden geactiveerd.',
            'licenses_remaining' => 'Nog :count licentie(s) zijn niet naar deze sleutel overgestapt.',
            'next_unusable' => 'Het privébestand van de volgende sleutel ontbreekt, heeft onveilige rechten of komt niet overeen met de publieke sleutel; activeren zou alle licenties zonder handtekening laten. Herstel eerst het sleutelbestand.',
            'cannot_retire_active' => 'Een actieve sleutel kan niet buiten gebruik worden gesteld.',
            'licenses_pinned' => 'De sleutel kan niet buiten gebruik worden gesteld omdat er licenties aan gekoppeld zijn.',
        ],
    ],
    'health' => [
        'healthy' => 'De licentieserver is gezond.',
        'columns' => [
            'severity' => 'Niveau',
            'issue' => 'Probleem',
        ],
        'severity' => [
            'error' => 'Fout',
            'warning' => 'Waarschuwing',
        ],
        'issues' => [
            'app_url_not_https' => 'APP_URL begint niet met https; downloadlinks worden door ERP-clients geweigerd.',
            'app_url_local' => 'APP_URL wijst naar een lokaal adres; in productie moet het het echte domein zijn.',
            'proxy_untrusted' => 'Verzoeken bevatten proxyheaders maar TRUSTED_PROXIES is leeg; de snelheidslimieten behandelen alle clients als één adres.',
            'clock_skew' => 'De serverklok wijkt :detail s af van de externe bron; ERP-clients kunnen antwoorden weigeren.',
            'clock_database_skew' => 'De applicatieklok wijkt :detail s af van de databaseklok.',
            'clock_source_unreachable' => 'De externe tijdbron was niet bereikbaar.',
        ],
    ],
    'reencrypt' => [
        'checked' => 'Gecontroleerd: :count licentiesleutels zijn te ontsleutelen en consistent (er is niets geschreven).',
        'done' => ':count licentiesleutels opnieuw versleuteld.',
        'failed' => ':count records die niet te ontsleutelen waren of waarvan de controlesom niet klopte, zijn ongewijzigd gebleven. Controleer of de oude APP_KEY in APP_PREVIOUS_KEYS staat.',
    ],
];
