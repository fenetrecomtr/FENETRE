<?php

/*
| Tableau d'état en direct et page d'état publique : textes de page, d'incident, d'abonnement, d'e-mail et d'administration.
*/

return [
    'status' => [
        'operational' => 'Opérationnel',
        'degraded' => 'Performances dégradées',
        'partial_outage' => 'Panne partielle',
        'major_outage' => 'Panne majeure',
        'maintenance' => 'En maintenance',
    ],
    'page' => [
        'title' => 'État du système',
        'description' => 'État actuel des services de :site, historique des pannes des 90 derniers jours et annonces de maintenance.',
    ],
    'maintenance' => [
        'generic' => 'Une maintenance planifiée sera effectuée afin d’améliorer nos services.',
        'title' => 'Maintenance planifiée',
    ],
    'incident' => [
        'titles' => [
            'down' => 'Interruption de service',
            'degraded' => 'Performances dégradées',
            'stale' => 'Problème de connectivité du service',
            'flapping' => 'Comportement instable du service',
            'up' => 'Incident de service',
            'pending' => 'Incident de service',
            'paused' => 'Incident de service',
            'maintenance' => 'Travaux de maintenance',
        ],
        'stages' => [
            'investigating' => 'Analyse en cours',
            'identified' => 'Cause identifiée',
            'monitoring' => 'Surveillance en cours',
            'resolved' => 'Résolu',
        ],
        'kinds' => [
            'investigating' => 'Analyse en cours',
            'identified' => 'Cause identifiée',
            'monitoring' => 'Surveillance en cours',
            'resolved' => 'Résolu',
            'note' => 'Remarque',
        ],
    ],
    'mail' => [
        'subject' => [
            'confirm' => 'Confirmez votre abonnement à la page d’état de :site',
            'incident_published' => ':site : nouvel incident signalé',
            'incident_update' => ':site : mise à jour d’un incident',
            'incident_resolved' => ':site : incident résolu',
            'maintenance' => ':site : annonce de maintenance planifiée',
        ],
        'heading' => [
            'confirm' => 'Notifications d’état de :site',
            'incident_published' => 'Un nouvel incident a été signalé',
            'incident_update' => 'Un incident a été mis à jour',
            'incident_resolved' => 'Un incident a été résolu',
            'maintenance' => 'Annonce de maintenance planifiée',
        ],
        'confirm_body' => 'Nous avons reçu une demande d’abonnement aux notifications d’état de :site. Cliquez sur le bouton ci-dessous pour activer votre abonnement.',
        'confirm_button' => 'Confirmer l’abonnement',
        'confirm_ignore' => 'Si vous n’êtes pas à l’origine de cette demande, vous pouvez ignorer cet e-mail ; vous ne recevrez aucune notification tant que vous n’aurez pas confirmé.',
        'view_incident' => 'Voir les détails de l’incident',
        'view_status' => 'Voir la page d’état',
        'footer' => 'Vous recevez ce message parce que vous êtes abonné à la page d’état de :site.',
        'unsubscribe' => 'Se désabonner',
    ],
    'components' => [
        'license_api' => [
            'name' => 'API de licences',
            'description' => 'Service d’activation et de vérification des licences.',
        ],
        'update_delivery' => [
            'name' => 'Distribution des mises à jour',
            'description' => 'Téléchargement des nouveaux paquets de version.',
        ],
        'website' => [
            'name' => 'Site web',
            'description' => 'Le site web public et l’espace client.',
        ],
        'support' => [
            'name' => 'Assistance',
            'description' => 'Tickets d’assistance et communication par e-mail.',
        ],
    ],
    'groups' => [
        'platform' => 'Services de la plateforme',
    ],
    'checks' => [
        'LicenseApiCheck' => 'Contrôle de l’API de licences',
        'UpdateDeliveryCheck' => 'Contrôle de la distribution des mises à jour',
        'WebsiteCheck' => 'Contrôle du site web',
        'SupportCheck' => 'Contrôle de l’assistance',
    ],
    'console' => [
        'refreshed' => 'Composants de la page d’état évalués ; modifiés : :changed.',
    ],
    'panel' => [
        'live' => [
            'navigation' => 'Tableau d’état en direct',
            'title' => 'Tableau d’état en direct',
            'description' => 'Se met à jour dès qu’une installation change d’état ; si la connexion est perdue, le tableau passe automatiquement à l’interrogation périodique.',
            'connected' => 'En direct',
            'polling' => 'Actualisation (:seconds s)',
            'strip_label' => 'Résumé des états',
            'attention' => 'À surveiller',
            'open_incidents' => 'Incidents ouverts : :count',
            'all_clear' => 'Aucune installation ne requiert votre attention.',
            'feed' => 'Derniers changements d’état',
            'feed_empty' => 'Aucun changement d’état n’a encore été enregistré.',
        ],
        'components' => [
            'model' => 'Composant d’état',
            'plural' => 'Composants d’état',
            'none' => 'Aucun',
            'sections' => [
                'content' => 'Contenu',
                'behavior' => 'Comportement',
            ],
            'fields' => [
                'name' => 'Nom',
                'description' => 'Description',
                'key' => 'Clé',
                'group_key' => 'Groupe',
                'sort' => 'Ordre',
                'check_class' => 'Contrôle interne',
                'status_override' => 'État manuel',
                'is_public' => 'Afficher sur la page d’état',
                'state' => 'Résultat du contrôle',
            ],
            'help' => [
                'key' => 'Lettres minuscules, chiffres et tirets bas ; il s’agit d’un identifiant permanent.',
                'group_key' => 'Les composants d’un même groupe apparaissent sous un seul titre sur la page.',
                'check_class' => 'Une fois sélectionné, l’état est déterminé automatiquement chaque minute ; sinon, seul l’état manuel s’applique.',
                'status_override' => 'Tant qu’il est défini, cet état est affiché à la place du résultat du contrôle (maintenance ou incident connu).',
                'is_public' => 'Si cette option est désactivée, le composant n’est visible que dans le panneau d’administration.',
            ],
        ],
    ],
    'tracker_issues' => '{1} Un incident a été enregistré sur 1 des :days derniers jours.|[2,*] Des incidents ont été enregistrés sur :count des :days derniers jours.',
];
