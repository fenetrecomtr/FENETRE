<?php

/*
| Genel site formları: alan etiketleri, doğrulama ve hata iletileri. İçerik (sayfa/yazı) çevirileri veritabanındadır.
*/

return [
    'forms' => [
        'fields' => [
            'name' => 'Nom et prénom',
            'email' => 'Adresse e-mail',
            'phone' => 'Téléphone',
            'company' => 'Entreprise',
            'subject' => 'Objet',
            'message' => 'Votre message',
            'consent' => 'Consentement',
        ],
        'errors' => [
            'token' => 'Le formulaire a expiré ou n’a pas pu être vérifié. Veuillez recharger la page et réessayer.',
            'captcha' => 'La vérification anti-robot a échoué. Veuillez recharger la page et réessayer.',
            'rate_limited' => 'Trop d’envois en peu de temps. Veuillez patienter un instant avant de réessayer.',
        ],
        'validation' => [
            'required' => 'Le champ :attribute est obligatoire.',
            'email' => 'Veuillez saisir une adresse e-mail valide.',
            'max' => 'Le champ :attribute ne peut pas dépasser :max caractères.',
            'min' => 'Le champ :attribute doit contenir au moins :min caractères.',
            'accepted' => 'Vous devez donner votre accord pour continuer.',
            'phone' => 'Veuillez saisir un numéro de téléphone valide avec l’indicatif du pays (par ex. +33 …).',
        ],
    ],
];
