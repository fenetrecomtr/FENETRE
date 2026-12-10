<?php

/*
| Destek: gelen e-posta hattı ve ERP ucu metinleri.
*/

return [
    'empty_body' => '(Le corps du message est vide)',
    'no_subject' => '(Sans objet)',
    'erp_errors' => [
        'https_required' => 'Ce point d’accès n’est disponible qu’en HTTPS.',
        'malformed_json' => 'Le corps de la requête doit être un objet JSON valide.',
        'payload_too_large' => 'Le corps de la requête dépasse la taille autorisée.',
        'unsupported_media_type' => 'La requête doit être envoyée en JSON (Content-Type : application/json).',
        'validation_failed' => 'Certains champs de la requête sont invalides.',
        'license_not_entitled' => 'Cette licence ne donne pas droit à l’accès au support.',
        'request_rejected' => 'La requête n’a pas pu être acceptée.',
        'unavailable' => 'Le support est momentanément indisponible. Veuillez réessayer plus tard.',
        'ticket_not_found' => 'Ticket introuvable.',
        'rate_limited' => 'Trop de requêtes. Veuillez réessayer plus tard.',
    ],
    'notes' => [
        'unverified_sender' => 'Ce message ressemblait à une réponse au ticket :ticket_no, mais l’expéditeur n’a pas pu être vérifié comme demandeur ou abonné de ce ticket. Il a été ouvert comme nouveau ticket ; fusionnez-le manuellement si nécessaire.',
        'attachments_rejected' => 'Certaines pièces jointes n’ont pas passé le contrôle de sécurité et n’ont pas été enregistrées :',
        'attachment_line' => '- :name (:reason)',
        'erp_diagnostics' => 'Diagnostic ERP :',
    ],
    'attachment_reasons' => [
        'too_many' => 'nombre maximal de pièces jointes dépassé',
        'total_too_large' => 'taille totale des pièces jointes dépassée',
        'empty' => 'le fichier est vide',
        'too_large' => 'le fichier est trop volumineux',
        'blocked_extension' => 'type de fichier exécutable ou dangereux',
        'extension_not_allowed' => 'type de fichier non autorisé',
        'mime_mismatch' => 'le contenu du fichier ne correspond pas à son extension',
        'suspicious_content' => 'contenu suspect',
        'storage_failed' => 'le fichier n’a pas pu être enregistré',
    ],
    'commands' => [
        'imap_disabled' => 'L’interrogation IMAP est désactivée.',
        'polled' => ':count message traité.|:count messages traités.',
        'queued' => ':count boîte aux lettres mise en file pour interrogation.|:count boîtes aux lettres mises en file pour interrogation.',
    ],
    'alerts' => [
        'mailbox_disabled' => [
            'title' => 'Boîte e-mail désactivée',
            'body' => 'La boîte :mailbox a été désactivée après des erreurs répétées ; les e-mails entrants ne sont plus lus. Dernière erreur : :error',
        ],
        'mailbox_reset' => [
            'title' => 'Point de reprise de la boîte réinitialisé',
            'body' => 'Le UIDVALIDITY du dossier de :mailbox a changé ; la boîte est relue depuis le début et les messages déjà traités sont ignorés comme doublons.',
        ],
        'inbound_flood' => [
            'title' => 'Limite de flux d’e-mails entrants dépassée',
            'body' => 'Les messages de :sender vers :mailbox sont ignorés à cause de la limite de flux. L’adresse est peut-être usurpée.',
        ],
    ],
];
