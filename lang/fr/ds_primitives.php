<?php

/*
| Temel bileşen metinleri (alan hatası, çip, avatar, ek dosya, dosya yükleme, karakter sayacı, fiyat, zorunlu alan notu, sayı artırıcı).
| Başlık ve düğme etiketleri tr ve en'de Başlık Büyük Harf kuralıyla yazılır; de, fr ve nl kendi yazım kuralındadır.
*/

return [
    'error_prefix' => 'Erreur :',
    'chip_remove' => 'Retirer :label',
    'avatar_unknown' => 'Utilisateur',
    'avatar_more' => ':count de plus',
    'error_summary_title' => 'Certains champs de ce formulaire doivent être corrigés.',
    'captcha_load_error' => 'La vérification de sécurité n’a pas pu être chargée. Vérifiez votre connexion et votre bloqueur de contenu, puis rechargez la page.',
    'attachments' => 'Pièces jointes',
    'attachment_remove' => 'Retirer la pièce jointe : :name',
    'attachment_nth' => ':name (fichier :position)',
    'attachment_status' => [
        'uploading' => 'Envoi en cours',
        'error' => 'Échec de l’envoi',
    ],
    'upload' => [
        'uploading' => 'Envoi en cours : :percent %',
        'done' => 'Les fichiers ont été envoyés.',
        'failed' => 'Le fichier n’a pas pu être envoyé. Vérifiez son type et sa taille, puis réessayez.',
        'choose' => 'Choisir un fichier',
        'choose_many' => 'Choisir des fichiers',
        'drop' => 'ou glissez les fichiers ici',
        'rejected' => 'Ces fichiers n’ont pas été acceptés (type ou nombre) : :names',
        'progress' => 'Progression de l’envoi',
    ],
    'characters' => [
        'truncated' => 'Le texte a été raccourci pour respecter la limite.',
        'limit' => 'Au maximum :max caractères.',
        'remaining' => 'Caractères restants : :count',
    ],
    'price_was' => 'Prix précédent :',
    'required_note' => 'Les champs marqués d’un * sont obligatoires.',
    'stepper' => [
        'decrease' => 'Diminuer',
        'increase' => 'Augmenter',
    ],
    'password' => [
        'show' => 'Afficher le mot de passe',
        'caps_lock' => 'La touche Verr. Maj est activée.',
    ],
];
