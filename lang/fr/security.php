<?php

return [
    'sudo' => [
        'title' => 'Confirmez votre mot de passe',
        'description' => 'Cette action est sensible. Saisissez de nouveau votre mot de passe pour continuer ; la confirmation reste valable un court instant.',
        'confirm' => 'Confirmer',
        'password' => 'Mot de passe',
        'helper' => 'Les actions sensibles exigent que vous saisissiez de nouveau votre mot de passe.',
        'required' => 'Vous devez confirmer de nouveau votre mot de passe pour cette action.',
        'failed' => 'Le mot de passe n’a pas pu être vérifié.',
        'confirmed' => 'Mot de passe confirmé.',
    ],
    'mail' => [
        'greeting' => 'Bonjour :name,',
        'invitation' => [
            'subject' => 'Invitation au panneau d’administration de :brand',
            'intro' => 'Un compte avec le rôle « :role » a été créé pour vous sur le panneau d’administration de :brand. Définissez votre mot de passe pour commencer à l’utiliser.',
            'action' => 'Définir mon mot de passe',
            'expires' => 'Ce lien est valable :hours heures et ne peut être utilisé qu’une seule fois.',
            'ignore' => 'Si vous n’attendiez pas cette invitation, vous pouvez ignorer cet e-mail.',
        ],
        'reset' => [
            'subject' => 'Lien de réinitialisation du mot de passe :brand',
            'intro' => 'Un administrateur a lancé la réinitialisation du mot de passe de votre compte. Définissez votre nouveau mot de passe à l’aide du lien ci-dessous.',
            'action' => 'Réinitialiser mon mot de passe',
            'expires' => 'Ce lien est valable :minutes minutes et ne peut être utilisé qu’une seule fois.',
            'ignore' => 'Si vous ne vous y attendiez pas, veuillez contacter votre administrateur.',
        ],
        'mfa_reset' => [
            'subject' => 'La MFA de votre compte :brand a été réinitialisée',
            'intro' => 'Un administrateur a réinitialisé l’authentification multifacteur (MFA) de votre compte. Il vous sera demandé de la reconfigurer lors de votre prochaine connexion.',
            'warning' => 'Si vous ne vous y attendiez pas, modifiez votre mot de passe et informez immédiatement votre administrateur.',
        ],
        'locked' => [
            'subject' => 'Votre compte a été temporairement verrouillé',
            'intro' => 'Votre compte a été temporairement verrouillé à cause de nombreuses tentatives de connexion échouées. Si ces tentatives sont les vôtres, vous pourrez réessayer à l’expiration du verrou ; si vous ne souhaitez pas attendre, déverrouillez le compte immédiatement avec le lien ci-dessous.',
            'action' => 'Déverrouiller le compte',
            'expires' => 'Ce lien est valable :minutes minutes.',
            'warning' => 'Si vous n’êtes pas à l’origine de ces tentatives, changez votre mot de passe après le déverrouillage et prévenez votre administrateur.',
        ],
        'email_changed' => [
            'subject' => 'L’adresse e-mail de votre compte :brand a été modifiée',
            'intro' => 'L’adresse e-mail liée à votre compte a été modifiée. Ce message est envoyé à votre ancienne adresse à titre d’information.',
            'warning' => 'Si vous n’êtes pas à l’origine de cette modification, prévenez immédiatement votre administrateur.',
        ],
        'new_device' => [
            'subject' => 'Nouvelle connexion à votre compte :brand',
            'intro' => 'Votre compte vient d’être utilisé depuis un appareil ou un navigateur que nous ne connaissions pas.',
            'details' => 'Adresse IP : :ip — Navigateur : :agent',
            'warning' => 'Si ce n’était pas vous, modifiez immédiatement votre mot de passe et informez votre administrateur.',
        ],
    ],
    'unlock' => [
        'title' => 'Déverrouiller le compte',
        'description' => 'Confirmez pour déverrouiller votre compte. Vous pourrez ensuite vous connecter normalement depuis la page de connexion.',
        'confirm' => 'Déverrouiller le compte',
    ],
    'alert' => [
        'title' => 'Tentatives de connexion échouées sur un compte',
        'subject' => 'Alerte de sécurité :brand',
        'body' => 'De nombreuses tentatives de connexion ont échoué sur le compte « :name » ; il a été verrouillé temporairement.',
    ],
];
