<?php

/*
| İletişim ve API güvenlik metinleri: ayar doğrulamaları, tercih sayfası, test gönderimi, özetler ve sürücü uyarıları.
*/

return [

    'destination_denied' => 'Voor wijzigingen aan server, poort, gebruikersnaam of versleuteling is de machtiging voor geheimenbeheer nodig; deze velden zijn niet opgeslagen.',
    'private_host' => 'De servernaam mag niet naar een intern netwerk (lokale naam of privé-IP-bereik) verwijzen.',
    'preferences' => [
        'title' => 'E-mailvoorkeuren',
        'intro' => 'Beheer hier de optionele berichten die :brand u stuurt.',
        'saved' => 'Uw voorkeuren zijn opgeslagen.',
        'save' => 'Opslaan',
        'mandatory' => 'Beveiligings-, account- en factuurberichten zijn nodig voor de werking van de dienst en kunnen niet worden uitgeschakeld.',
        'descriptions' => [
            'product' => 'Nieuwe versies en productaankondigingen.',
            'marketing' => 'Promotie- en marketingberichten (alleen met uw toestemming).',
        ],
    ],
    'test_sms' => [
        'not_allowed' => 'Test-sms’jes kunnen alleen naar de in de configuratie toegestane testnummers worden gestuurd (COMMS_SMS_TEST_NUMBERS).',
    ],

];
