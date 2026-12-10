<?php

/*
| Textes de la couche de données du tableau de bord : alertes de sécurité, messages de validation des préférences et sorties de commandes.
| Les titres et les phrases suivent l’orthographe française courante.
*/

return [

    'security' => [
        'checks' => [
            'security_txt' => [
                'title' => 'Validité de security.txt',
                'disabled' => 'security.txt n’est pas publié ; les chercheurs en sécurité ne peuvent pas vous contacter.',
                'missing_expires' => 'Le champ obligatoire « Expires » est absent du fichier security.txt.',
                'expired' => 'security.txt a expiré le :date et n’est plus diffusé.',
                'expiring' => 'security.txt expire dans :days jour (:date). Prolongez sa validité.|security.txt expire dans :days jours (:date). Prolongez sa validité.',
            ],
            'signing_key' => [
                'title' => 'Clé de signature des licences',
                'no_active_key' => 'Des licences actives existent, mais aucune clé de signature n’est active.',
                'rotation_due' => 'La clé de signature active est utilisée depuis :days jour et aucune clé suivante n’est prête. Planifiez une rotation des clés.|La clé de signature active est utilisée depuis :days jours et aucune clé suivante n’est prête. Planifiez une rotation des clés.',
            ],
            'admin_mfa' => [
                'title' => 'Authentification multifacteur des administrateurs',
                'uncovered' => 'L’authentification multifacteur n’est pas configurée pour :count compte administrateur.|L’authentification multifacteur n’est pas configurée pour :count comptes administrateurs.',
            ],
            'failed_logins' => [
                'title' => 'Tentatives de connexion échouées',
                'spike' => ':count tentative avec un mot de passe incorrect a eu lieu au cours de la dernière heure.|:count tentatives avec un mot de passe incorrect ont eu lieu au cours de la dernière heure.',
            ],
            'locked_accounts' => [
                'title' => 'Comptes verrouillés',
                'locked' => ':count compte administrateur est actuellement verrouillé.|:count comptes administrateurs sont actuellement verrouillés.',
            ],
            'unsigned_release' => [
                'title' => 'Versions non signées',
                'unsigned' => ':count version publiée n’a pas de somme de contrôle ou de signature ; les clients ne peuvent pas vérifier le paquet.|:count versions publiées n’ont pas de somme de contrôle ou de signature ; les clients ne peuvent pas vérifier le paquet.',
            ],
            'failed_jobs' => [
                'title' => 'Tâches de fond échouées',
                'failed' => ':count tâche de fond a échoué au cours des dernières 24 heures.|:count tâches de fond ont échoué au cours des dernières 24 heures.',
            ],
            'realtime' => [
                'title' => 'Connexion en temps réel',
                'unreachable' => 'Le serveur temps réel (port :port) est inaccessible ; les panneaux se mettent à jour par interrogation.',
            ],
            'search' => [
                'title' => 'Moteur de recherche',
                'unreachable' => 'Le moteur de recherche avancé est inaccessible ; la recherche utilise temporairement le moteur de base de données.',
            ],
            'debug_mode' => [
                'title' => 'Mode débogage',
                'enabled' => 'Le mode débogage est activé en production ; les pages d’erreur détaillées peuvent divulguer des informations internes.',
            ],
        ],
    ],

    'preferences' => [
        'version_conflict' => 'La disposition a été modifiée dans un autre onglet. Actualisez la page et réessayez.',
        'unknown_widget' => 'Sélection de widget non valide.',
        'not_hideable' => 'Ce widget ne peut pas être masqué.',
        'invalid_span' => 'Largeur de widget non valide.',
    ],

    'commands' => [
        'snapshot_done' => 'Historique quotidien des indicateurs enregistré (:count nouvelle ligne).|Historique quotidien des indicateurs enregistré (:count nouvelles lignes).',
        'warm_done' => 'Cache du tableau de bord préchauffé.',
        'prune_done' => 'Nettoyage effectué : :dismissals reports, :recent lignes d’éléments récents.',
    ],

];
