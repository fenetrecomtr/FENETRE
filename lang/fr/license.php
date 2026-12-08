<?php

/*
| Lisans sunucusu: enum etiketleri, API hata iletileri ve imza anahtarı komut metinleri.
*/

return [
    'statuses' => [
        'active' => 'Active',
        'suspended' => 'Suspendue',
        'revoked' => 'Révoquée',
    ],
    'verdicts' => [
        'active' => 'Active',
        'invalid' => 'Invalide',
        'expired' => 'Expirée',
        'domain_mismatch' => 'Domaine non concordant',
        'suspended' => 'Suspendue',
    ],
    'activation_statuses' => [
        'active' => 'Liée',
        'released' => 'Libérée',
    ],
    'grant_effects' => [
        'grant' => 'Ajouter',
        'deny' => 'Retirer',
    ],
    'request_statuses' => [
        'open' => 'Ouverte',
        'in_progress' => 'En cours',
        'granted' => 'Accordée',
        'declined' => 'Refusée',
        'cancelled' => 'Annulée',
    ],
    'release_statuses' => [
        'processing' => 'En traitement',
        'failed' => 'Échec',
        'draft' => 'Brouillon',
        'published' => 'Publiée',
        'withdrawn' => 'Retirée',
    ],
    'endpoints' => [
        'activate' => 'Activation',
        'check' => 'Vérification',
        'module/request' => 'Demande de module',
        'update/check' => 'Vérification de mise à jour',
        'update/download' => 'Téléchargement de mise à jour',
        'update/package' => 'Téléchargement du paquet',
    ],
    'outcomes' => [
        'active' => 'Active',
        'invalid' => 'Invalide',
        'expired' => 'Expirée',
        'suspended' => 'Suspendue',
        'domain_mismatch' => 'Domaine non concordant',
        'validation_failed' => 'Validation échouée',
        'rate_limited' => 'Limite de débit atteinte',
        'signing_unavailable' => 'Signature indisponible',
        'link_invalid' => 'Lien invalide',
        'not_found' => 'Introuvable',
        'error' => 'Erreur',
    ],
    'key_statuses' => [
        'next' => 'Suivante',
        'active' => 'Active',
        'retired' => 'Retirée',
    ],
    'reasons' => [
        'sharing_detected' => 'Suspendue automatiquement en raison d’un soupçon de partage de licence.',
    ],
    'errors' => [
        'malformed_json' => 'Le corps de la requête n’est pas un objet JSON valide.',
        'payload_too_large' => 'Le corps de la requête est trop volumineux.',
        'unsupported_media_type' => 'Le type de contenu doit être JSON.',
        'validation_failed' => 'Les champs de la requête sont invalides.',
        'rate_limited' => 'Trop de requêtes. Veuillez réessayer plus tard.',
        'method_not_allowed' => 'Ce point d’accès n’accepte que POST.',
        'signing_unavailable' => 'Le service de signature est momentanément indisponible.',
        'server_error' => 'Une erreur serveur inattendue s’est produite.',
        'invalid_download_link' => 'Le lien de téléchargement est invalide ou a expiré.',
        'not_found' => 'La ressource demandée est introuvable.',
    ],
    'keys' => [
        'generated' => 'Clé de signature générée : :kid (statut : :status).',
        'fingerprint' => 'Empreinte (SHA-256) : :fingerprint',
        'healthy' => 'Les clés de signature sont saines.',
        'columns' => [
            'key' => 'Clé',
            'issue' => 'Problème',
        ],
        'issues' => [
            'directory_unsafe' => 'Le répertoire des clés n’est pas sûr : il doit être un chemin absolu situé hors du répertoire du projet.',
            'directory_missing' => 'Le répertoire des clés n’existe pas.',
            'directory_permissions' => 'Les permissions du répertoire des clés sont trop larges (propriétaire seul, 0700).',
            'no_active_key' => 'Aucune clé de signature active.',
            'file_missing' => 'Le fichier de clé privée est absent ou illisible.',
            'file_permissions' => 'Les permissions du fichier de clé privée sont trop larges (lecture propriétaire seule, 0400).',
            'file_unreadable' => 'La clé privée ne peut pas être chargée (fichier corrompu ou mauvaise phrase secrète).',
            'fingerprint_mismatch' => 'La clé privée ne correspond pas à la clé publique enregistrée.',
        ],
        'errors' => [
            'invalid_kid' => 'L’identifiant de clé ne peut contenir que des minuscules, des chiffres et des tirets (32 caractères au maximum).',
            'bits_too_small' => 'La longueur de la clé RSA doit être d’au moins :bits bits.',
            'min_client_version_required' => '--min-client-version (X.Y.Z) est obligatoire avec --next.',
            'active_exists' => 'Une clé active existe déjà ; utilisez --next pour la rotation.',
            'kid_taken' => 'Cet identifiant de clé est déjà utilisé.',
            'file_exists' => 'Un fichier de clé existe déjà pour cet identifiant ; il ne sera pas écrasé.',
            'directory_not_configured' => 'Le répertoire des clés n’est pas configuré (LICENSE_SIGNING_KEYS_DIRECTORY).',
            'directory_unsafe' => 'Le répertoire des clés doit être un chemin absolu situé hors du répertoire du projet (y compris storage et public).',
            'generation_failed' => 'La paire de clés n’a pas pu être générée.',
            'write_failed' => 'Le fichier de clé privée n’a pas pu être écrit.',
            'not_next' => 'Seule une clé « suivante » peut être activée.',
            'licenses_remaining' => 'Encore :count licence(s) n’ont pas basculé vers cette clé.',
            'next_unusable' => 'Le fichier privé de la clé suivante est absent, a des permissions non sûres ou ne correspond pas à sa clé publique ; l’activer laisserait toutes les licences sans signature. Réparez d’abord le fichier de clé.',
            'cannot_retire_active' => 'Une clé active ne peut pas être retirée.',
            'licenses_pinned' => 'La clé ne peut pas être retirée car des licences y sont liées.',
        ],
    ],
    'health' => [
        'healthy' => 'Le serveur de licences est en bon état.',
        'columns' => [
            'severity' => 'Niveau',
            'issue' => 'Problème',
        ],
        'severity' => [
            'error' => 'Erreur',
            'warning' => 'Avertissement',
        ],
        'issues' => [
            'app_url_not_https' => 'APP_URL ne commence pas par https ; les liens de téléchargement sont rejetés par les clients ERP.',
            'app_url_local' => 'APP_URL pointe vers une adresse locale ; en production, ce doit être le vrai domaine.',
            'proxy_untrusted' => 'Les requêtes portent des en-têtes de proxy mais TRUSTED_PROXIES est vide ; les limites de débit traitent tous les clients comme une seule adresse.',
            'clock_skew' => 'L’horloge du serveur s’écarte de :detail s de la source externe ; les clients ERP peuvent rejeter les réponses.',
            'clock_database_skew' => 'L’horloge de l’application s’écarte de :detail s de celle de la base de données.',
            'clock_source_unreachable' => 'La source de temps externe est injoignable.',
        ],
    ],
    'reencrypt' => [
        'checked' => 'Vérifié : :count clés de licence sont déchiffrables et cohérentes (rien n’a été écrit).',
        'done' => ':count clés de licence rechiffrées.',
        'failed' => ':count enregistrements non déchiffrables ou dont l’empreinte ne correspondait pas sont restés inchangés. Vérifiez que l’ancienne APP_KEY figure dans APP_PREVIOUS_KEYS.',
    ],
];
