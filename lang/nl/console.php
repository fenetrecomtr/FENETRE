<?php

/*
| Konsol komutlarının (kurtarma, rol, saklama süresi ve panel adresi) çıktı metinleri.
*/

return [
    'account_missing' => 'Er is geen account geregistreerd met dit e-mailadres.',
    'owner_granted' => 'Het account is nu een actieve Eigenaar; bij de eerste aanmelding wordt de MFA-installatie gevraagd.',
    'mfa_reset' => 'MFA is gereset; het account moet het bij de volgende aanmelding opnieuw instellen.',
    'roles_owner_exists' => 'Er bestaat al een Eigenaar; er is niets gewijzigd.',
    'roles_no_active' => 'Er is geen actieve gebruiker, dus er kon geen Eigenaar worden toegewezen. Maak het beheerdersaccount aan met `db:seed --class=AdminUserSeeder`.',
    'roles_migrated' => 'Er zijn rollen toegewezen aan :count account.|Er zijn rollen toegewezen aan :count accounts.',
    'activity_pruned' => ':count activiteitsrecord is verwijderd.|:count activiteitsrecords zijn verwijderd.',
    'activity_retention_too_short' => 'De bewaartermijn is te kort (minimaal :default dagen, en minimaal :security dagen voor beveiligingslogboeken); er zijn geen records verwijderd.',
    'login_attempts_pruned' => ':count aanmeldpoging is verwijderd.|:count aanmeldpogingen zijn verwijderd.',
    'login_attempts_retention_too_short' => 'De bewaartermijn is te kort (minimaal :days dagen); er zijn geen records verwijderd.',
    'panel_reset_unsaved' => 'De instelling in de database kon niet worden geschreven; alleen de spiegel is gereset. Herhaal de opdracht zodra de database weer beschikbaar is.',
    'panel_changed' => 'Gebruikt u de routecache, voer dan `php artisan route:cache` uit; werk de Nginx-regel voor de aanmeldlimiet bij naar het nieuwe adres.',
    'panel_address' => 'Paneeladres: :url',
    'panel_login' => 'Aanmeldpagina: :url',
    'panel_out_of_sync' => 'De instelling in de database wijkt af of is onleesbaar (:stored). Synchroniseer deze met `panel:path --sync`.',

    'design' => [
        'adoption_directory' => ':directory (:files weergaven)',
        'adoption_row' => 'componenten :components · ruwe tags :raw · inline stijlen :styles',
        'adoption_total' => 'Totaal van ruwe tags en inline stijlen: :count (doel 0; de rest staat in de uitzonderingentabel van de test).',
        'tokens_extension' => 'De bestandsnaam moet eindigen op .tokens.json.',
        'tokens_written' => 'Tokens geschreven: :path',
    ],
    'lang_add' => [
        'invalid_code' => 'De taalcode moet uit 2 of 3 kleine letters bestaan (bijv. es).',
        'exists' => 'De taal :code bestaat al.',
        'invalid_name' => 'De taalnaam mag niet leeg zijn en geen aanhalingstekens of backslashes bevatten.',
        'invalid_region' => 'De regiocode moet uit 2 hoofdletters bestaan (bijv. ES).',
        'created' => 'Skelet lang/:code aangemaakt.',
        'config_malformed' => 'config/locales.php heeft niet de verwachte indeling; de taal is niet geregistreerd.',
        'config_manual' => 'Voeg dit handmatig toe aan de lijst “supported” in config/locales.php: :entry',
        'registered' => ':entry (:region) is toegevoegd aan config/locales.php.',
        'config_hint' => 'Voeg dit toe aan de lijst “supported” in config/locales.php: :entry',
        'fill_hint' => 'Gebruik Systeem > Vertalingenbeheer om de waarden in te vullen.',
    ],
    'lang_check' => [
        'consistent' => 'De taalbestanden zijn consistent.',
        'issues_found' => ':count probleem gevonden.|:count problemen gevonden.',
        'columns' => ['Type', 'Taal', 'Bestand', 'Sleutel', 'Detail'],
    ],
    'permissions' => [
        'consistent' => 'De rechtencatalogus is consistent.',
        'no_policy' => 'Resource zonder policy: :resource',
        'ungated_page' => 'Pagina zonder rechtencontrole: :class',
        'ungated_widget' => 'Widget zonder rechtencontrole: :class',
        'malformed' => 'Onjuist opgebouwd recht: :value',
        'duplicate' => 'Een rechtenwaarde komt dubbel voor.',
        'not_owner' => 'Recht ontbreekt bij de rol Eigenaar: :value',
        'dead' => 'Dood recht (nergens afgedwongen): :value',
    ],
];
