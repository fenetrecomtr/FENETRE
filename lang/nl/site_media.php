<?php

/*
| Medya klasör haritası etiketleri, tohum görsellerinin alternatif metinleri ve `site:media-relayout` çıktısı.
| Klasör haritasının kendisi `App\Support\Media\MediaFolders` sınıfındadır.
*/

return [
    'folders' => [
        'genel' => 'Algemeen',
        'marka' => 'Merk',
        'ikon' => 'Pictogrammen',
        'kurumsal' => 'Bedrijf',
        'hizmetler' => 'Diensten',
        'erp-crm' => 'ERP en CRM',
        'referanslar' => 'Referenties',
        'projeler' => 'Projecten',
        'blog' => 'Blog',
        'belgeler' => 'Documenten',
    ],

    'command' => [
        'nothing' => 'Er is geen media om te verplaatsen; alle records staan al in de mapindeling.',
        'collection' => 'Collectie',
        'from' => 'Huidig pad',
        'to' => 'Nieuw pad',
        'meaningless' => ':count bestand heeft een naam die alleen uit cijfers bestaat; upload het opnieuw met een zinvolle naam.|:count bestanden hebben een naam die alleen uit cijfers bestaat; upload ze opnieuw met een zinvolle naam.',
        'dry_run' => ':count record wordt verplaatst. Voer de opdracht uit met --apply om het plan toe te passen.|:count records worden verplaatst. Voer de opdracht uit met --apply om het plan toe te passen.',
        'applied' => ':count record is verplaatst.|:count records zijn verplaatst.',
    ],

    'alt' => [
        'logo' => 'Tijdelijk logosymbool dat wordt getoond totdat het merklogo is geüpload',
        'share' => 'Standaard deelafbeelding met een logosymbool en tijdelijke tekstlijnen',
        'app_icon' => 'Bron van het app-pictogram met een logosymbool op een effen achtergrond',
        'company' => 'Schematische illustratie van teamlidkaarten en bedrijfscijfers',
        'setup' => 'Schematische illustratie van servereenheden en een voltooide installatiecontrole',
        'migration' => 'Schematische illustratie van een spreadsheet die naar een lijst met systeemrecords wordt overgezet',
        'training' => 'Schematische illustratie van een trainingsbord met stappen en deelnemers',
        'support' => 'Schematische illustratie van een supportgesprek en een ticketkaart',
        'reference_retail' => 'Schematische illustratie van een klantreferentiekaart voor een handelsbedrijf met een citaat en drie kerncijfers',
        'reference_manufacturing' => 'Schematische illustratie van een klantreferentiekaart voor een producent met een citaat en drie kerncijfers',
        'reference_services' => 'Schematische illustratie van een klantreferentiekaart voor een dienstverlenend bedrijf met een citaat en drie kerncijfers',
        'project_rollout' => 'Schematische illustratie van een projecttijdlijn met balken per fase',
        'project_data_migration' => 'Schematische illustratie van een voortgangsring en de migratiefasen',
        'project_integration' => 'Schematische illustratie van een centraal systeem dat is gekoppeld aan zes andere systemen',
    ],
];
