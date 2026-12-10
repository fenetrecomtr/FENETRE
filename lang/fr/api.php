<?php

/*
| Genel API, webhook ve geliştirici paneli metinleri (API hata gövdeleri dahil).
*/

return [
    'scopes' => [
        'api:access' => 'Accès à l’API (portée de base requise)',
        'customers:read' => 'Lire les clients',
        'licenses:read' => 'Lire les licences',
        'tickets:read' => 'Lire les tickets d’assistance',
        'tickets:reply' => 'Répondre aux tickets d’assistance',
        'payments:read' => 'Lire les paiements',
    ],
    'actions' => [
        'copy' => 'Copier',
        'close' => 'Fermer',
    ],
    'tags' => [
        'meta' => 'État du service et informations sur le jeton',
        'customers' => 'Fiches clients',
        'licenses' => 'Fiches de licences (les clés de licence ne sont jamais exposées)',
        'tickets' => 'Tickets d’assistance et réponses',
        'payments' => 'Fiches de paiements',
    ],
    'openapi' => [
        'description' => 'API REST publique du panneau d’administration. L’authentification se fait avec un jeton d’accès personnel envoyé en tant que jeton Bearer.',
        'security' => 'Jeton d’accès personnel créé dans le panneau d’administration. Le droit effectif est l’intersection de la portée du jeton et des permissions de rôle actuelles du propriétaire.',
        'ok' => 'Réponse réussie.',
        'unauthenticated' => 'Jeton manquant, invalide, expiré ou révoqué.',
        'forbidden' => 'Le jeton n’a pas la portée requise ou la requête n’est pas autorisée.',
        'validation_failed' => 'La requête n’a pas passé la validation.',
        'rate_limited' => 'Trop de requêtes. Réessayez après le délai indiqué dans l’en-tête Retry-After.',
    ],
    'problems' => [
        'validation_failed' => [
            'title' => 'Échec de la validation',
            'detail' => 'La requête contient des données invalides.',
        ],
        'forbidden' => [
            'title' => 'Interdit',
            'detail' => 'Vous n’êtes pas autorisé à effectuer cette action.',
        ],
        'not_found' => [
            'title' => 'Introuvable',
            'detail' => 'La ressource demandée n’existe pas.',
        ],
        'rate_limited' => [
            'title' => 'Trop de requêtes',
            'detail' => 'La limite de requêtes est dépassée. Veuillez réessayer plus tard.',
        ],
        'unauthenticated' => [
            'title' => 'Non authentifié',
            'detail' => 'Un jeton d’accès valide est requis.',
        ],
        'method_not_allowed' => [
            'title' => 'Méthode non autorisée',
            'detail' => 'Cette méthode HTTP n’est pas prise en charge par ce point de terminaison.',
        ],
        'server_error' => [
            'title' => 'Erreur du serveur',
            'detail' => 'La requête n’a pas pu être traitée. Indiquez l’identifiant de requête lorsque vous contactez l’assistance.',
        ],
        'bad_request' => [
            'title' => 'Requête incorrecte',
            'detail' => 'La requête n’a pas pu être comprise.',
        ],
        'api_disabled' => [
            'title' => 'API désactivée',
            'detail' => 'L’API est actuellement désactivée.',
        ],
        'ip_not_allowed' => [
            'title' => 'Adresse IP non autorisée',
            'detail' => 'Ce jeton ne peut pas être utilisé depuis votre adresse IP.',
        ],
        'insufficient_scope' => [
            'title' => 'Portée insuffisante',
            'detail' => 'Le jeton n’a pas la portée requise pour ce point de terminaison.',
            'detail_with_scope' => 'Le jeton n’a pas la portée requise : :scope.',
        ],
        'idempotency_key_invalid' => [
            'title' => 'Clé d’idempotence invalide',
            'detail' => 'L’en-tête Idempotency-Key doit contenir de 1 à 255 caractères ASCII imprimables.',
        ],
        'idempotency_in_progress' => [
            'title' => 'Requête en cours',
            'detail' => 'Une requête avec cette clé d’idempotence est encore en cours de traitement.',
        ],
        'idempotency_key_reused' => [
            'title' => 'Clé d’idempotence réutilisée',
            'detail' => 'Cette clé d’idempotence a déjà été utilisée avec une autre requête.',
        ],
        'ticket_not_writable' => [
            'title' => 'Ticket non modifiable',
            'detail' => 'Le ticket ne peut pas recevoir cette réponse dans son état actuel.',
        ],
    ],
    'tokens' => [
        'model' => 'Jeton d’API',
        'plural' => 'Jetons d’API',
        'never_used' => 'Jamais utilisé',
        'fields' => [
            'name' => 'Nom',
            'description' => 'Description',
            'owner' => 'Propriétaire',
            'days' => 'Durée de vie (jours)',
            'days_help' => 'Entre 1 et :max jours.',
            'scopes' => 'Portées',
            'scopes_help' => 'Seules les portées autorisées par le rôle du propriétaire sont proposées.',
            'ip_allowlist' => 'Adresses IP autorisées',
            'ip_allowlist_help' => 'Facultatif. Adresses IP ou plages CIDR ; laissez vide pour ne poser aucune restriction.',
            'ip_allowlist_required' => 'Obligatoire. Adresses IP ou plages CIDR.',
            'ip_invalid' => 'Saisissez une adresse IP ou une plage CIDR valide.',
            'expires_at' => 'Expiration',
            'last_used' => 'Dernière utilisation',
            'status' => 'Statut',
        ],
        'status' => [
            'active' => 'Actif',
            'revoked' => 'Révoqué',
            'expired' => 'Expiré',
        ],
        'actions' => [
            'create' => 'Créer un jeton d’API',
            'usage' => 'Utilisation',
            'renew' => 'Renouveler',
            'revoke' => 'Révoquer',
        ],
        'created' => [
            'title' => 'Jeton créé',
            'body' => 'Copiez ce jeton maintenant. Il n’est affiché qu’une seule fois et ne pourra plus être consulté ensuite.',
        ],
        'renew' => [
            'heading' => 'Renouveler le jeton',
            'description' => 'Un nouveau jeton est créé avec les mêmes paramètres. L’ancien jeton cesse de fonctionner après :hours heures.',
        ],
        'revoke' => [
            'heading' => 'Révoquer le jeton',
            'description' => 'Le jeton cesse immédiatement de fonctionner. Cette action est irréversible.',
            'done' => 'Jeton révoqué.',
        ],
        'usage' => [
            'heading' => 'Utilisation de « :name »',
            'summary' => '30 derniers jours : :requests requêtes, :errors erreurs, :limited limitées.',
        ],
        'errors' => [
            'lifetime' => 'La durée de vie doit être comprise entre 1 et :max jours.',
            'allowlist_required' => 'Une liste d’adresses IP autorisées est requise pour les nouveaux jetons.',
            'owner_missing' => 'Le propriétaire du jeton n’existe plus.',
            'not_renewable' => 'Seul un jeton actif peut être renouvelé ; créez un nouveau jeton pour un jeton révoqué ou expiré.',
            'unknown_scope' => 'Portée inconnue : :scope.',
            'scope_not_granted' => 'Le propriétaire du jeton n’est pas autorisé à utiliser cette portée : :scope.',
        ],
    ],
    'webhooks' => [
        'model' => 'Point de terminaison webhook',
        'plural' => 'Points de terminaison webhook',
        'test_queued' => 'Événement de test mis en file d’attente.',
        'fields' => [
            'name' => 'Nom',
            'url' => 'URL',
            'url_help' => 'Doit être une adresse HTTPS publique. Les adresses privées et internes sont bloquées.',
            'description' => 'Description',
            'events' => 'Événements',
            'events_count' => 'Événements',
            'status' => 'Statut',
            'last_success' => 'Dernier succès',
            'last_failure' => 'Dernier échec',
            'consecutive_failures' => 'Échecs consécutifs',
        ],
        'status' => [
            'active' => 'Actif',
            'disabled' => 'Désactivé',
            'auto_disabled' => 'Désactivé automatiquement',
        ],
        'actions' => [
            'create' => 'Créer un point de terminaison webhook',
            'test' => 'Envoyer un événement de test',
            'enable' => 'Activer',
            'disable' => 'Désactiver',
            'rotate' => 'Renouveler la clé secrète',
        ],
        'rotate' => [
            'heading' => 'Renouveler la clé secrète',
            'description' => 'Une nouvelle clé secrète est générée. L’ancienne clé reste valide pendant :hours heures supplémentaires afin que les destinataires puissent basculer sans interruption.',
        ],
        'secret' => [
            'title' => 'Clé secrète de signature',
            'body' => 'Copiez cette clé secrète maintenant. Elle n’est affichée qu’une seule fois et ne pourra plus être consultée ensuite.',
        ],
        'errors' => [
            'limit' => 'Le nombre maximal de :max points de terminaison webhook est atteint.',
            'payload_expired' => 'Le contenu de cette livraison a expiré et ne peut plus être renvoyé.',
        ],
        'url_errors' => [
            'malformed' => 'L’URL est mal formée.',
            'userinfo' => 'L’URL ne doit pas contenir d’identifiants.',
            'scheme' => 'L’URL doit utiliser HTTPS.',
            'port' => 'Ce port n’est pas autorisé.',
            'unresolvable' => 'Le nom d’hôte n’a pas pu être résolu.',
            'private_address' => 'L’URL pointe vers une adresse privée ou interne.',
        ],
        'events' => [
            'license' => [
                'issued' => 'Licence émise',
                'activated' => 'Licence activée',
                'expiring' => 'Licence bientôt expirée',
                'expired' => 'Licence expirée',
                'suspended' => 'Licence suspendue',
                'revoked' => 'Licence révoquée',
                'module_granted' => 'Module de licence attribué',
            ],
            'release' => [
                'published' => 'Version publiée',
            ],
            'payment' => [
                'succeeded' => 'Paiement réussi',
                'failed' => 'Paiement échoué',
                'refunded' => 'Paiement remboursé',
            ],
            'subscription' => [
                'renewed' => 'Abonnement renouvelé',
                'renewal_failed' => 'Échec du renouvellement de l’abonnement',
                'cancelled' => 'Abonnement résilié',
            ],
            'billing' => [
                'invoice_issued' => 'Facture émise',
                'invoice_overdue' => 'Facture en retard',
            ],
            'support' => [
                'ticket_created' => 'Ticket d’assistance créé',
                'ticket_replied_customer' => 'Le client a répondu au ticket',
            ],
            'webhook' => [
                'test' => 'Événement de test',
            ],
        ],
    ],
    'deliveries' => [
        'model' => 'Livraison webhook',
        'plural' => 'Livraisons webhook',
        'fields' => [
            'created_at' => 'Heure',
            'endpoint' => 'Point de terminaison',
            'event' => 'Événement',
            'attempt' => 'Tentative',
            'status' => 'Statut',
            'response_status' => 'Statut HTTP',
            'duration' => 'Durée',
        ],
        'status' => [
            'pending' => 'En attente',
            'retrying' => 'Nouvelle tentative',
            'succeeded' => 'Réussie',
            'failed' => 'Échouée',
            'abandoned' => 'Abandonnée',
        ],
        'actions' => [
            'response' => 'Voir la réponse',
            'replay' => 'Renvoyer',
        ],
        'response' => [
            'heading' => 'Réponse du destinataire',
            'empty' => 'Aucune réponse n’a été reçue.',
        ],
        'replay' => [
            'heading' => 'Renvoyer la livraison',
            'description' => 'La livraison est renvoyée avec le même identifiant d’événement, sous la forme d’un nouvel enregistrement de livraison.',
            'done' => 'Livraison mise en file d’attente pour renvoi.',
        ],
    ],
    'overview' => [
        'navigation' => 'Aperçu de l’API',
        'title' => 'Aperçu de l’API',
        'download' => 'Télécharger le document OpenAPI',
        'columns' => [
            'scope' => 'Portée',
            'description' => 'Description',
            'method' => 'Méthode',
            'path' => 'Chemin',
            'required_scope' => 'Portée requise',
            'summary' => 'Résumé',
        ],
        'sections' => [
            'base' => 'Adresse de base',
            'scopes' => 'Portées',
            'endpoints' => 'Points de terminaison',
        ],
    ],
    'console' => [
        'openapi_written' => 'Document OpenAPI écrit : :path',
        'prune_done' => ':logs enregistrements de journal d’API purgés et :payloads contenus de webhook effacés.',
        'recover_done' => ':count livraison a été remise en file d’attente.|:count livraisons ont été remises en file d’attente.',
    ],

    'settings' => [
        'navigation' => 'Paramètres de l’API',
        'title' => 'Paramètres de l’API',
        'intro' => 'Un champ vide utilise la valeur de l’environnement (.env) ; un champ renseigné la remplace. Les clés de sécurité et les règles SSRF ne peuvent pas être modifiées depuis le panneau.',
        'environment_default' => 'Valeur par défaut de l’environnement',
        'on' => 'Activé',
        'off' => 'Désactivé',
        'sections' => [
            'access' => 'Accès et limites',
            'webhooks' => 'Webhooks sortants',
        ],
        'fields' => [
            'enabled' => 'État de l’API',
            'require_ip_allowlist' => 'Liste d’adresses IP autorisées obligatoire',
            'token_default_days' => 'Durée de vie par défaut du jeton (jours)',
            'token_max_days' => 'Durée de vie maximale du jeton (jours)',
            'rate_limit_per_minute' => 'Requêtes par minute (par jeton)',
            'webhooks_enabled' => 'État des webhooks',
            'webhooks_max_endpoints' => 'Nombre maximal de points de terminaison webhook',
        ],
    ],
];
