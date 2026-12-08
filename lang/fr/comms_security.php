<?php

/*
| İletişim ve API güvenlik metinleri: ayar doğrulamaları, tercih sayfası, test gönderimi, özetler ve sürücü uyarıları.
*/

return [

    'destination_denied' => 'Modifier le serveur, le port, l’identifiant ou le chiffrement exige l’autorisation de gérer les secrets ; ces champs n’ont pas été enregistrés.',
    'private_host' => 'Le nom du serveur ne peut pas pointer vers un réseau interne (nom local ou plage d’IP privée).',
    'preferences' => [
        'title' => 'Préférences e-mail',
        'intro' => 'Gérez ici les messages facultatifs que :brand vous envoie.',
        'saved' => 'Vos préférences ont été enregistrées.',
        'save' => 'Enregistrer',
        'mandatory' => 'Les messages de sécurité, de compte et de facturation sont nécessaires au fonctionnement du service et ne peuvent pas être désactivés.',
        'descriptions' => [
            'product' => 'Nouvelles versions et annonces produit.',
            'marketing' => 'Promotions et messages marketing (uniquement avec votre accord).',
        ],
    ],
    'test_sms' => [
        'not_allowed' => 'Les SMS de test ne peuvent être envoyés qu’aux numéros de test autorisés dans la configuration (COMMS_SMS_TEST_NUMBERS).',
    ],

];
