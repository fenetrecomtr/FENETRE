<?php

/*
| Moteur de surveillance : sorties des commandes.
*/

return [
    'dispatch' => [
        'queued' => 'Mis en file d’attente pour vérification. Moniteurs : :monitors ; lots : :batches.',
    ],
    'probe' => [
        'not_found' => 'Aucun moniteur ne correspond à cet identifiant.',
        'queued' => 'La vérification a été mise en file d’attente.',
        'result' => ':domain : :outcome (:latency ms)',
    ],
    'evaluate' => [
        'done' => 'Évaluation terminée. Changements d’état : :changed ; rappels : :reminders.',
    ],
    'critical' => [
        'outage_title' => 'Panne généralisée suspectée',
        'outage_body' => ':failed moniteurs sur :total ont échoué lors du même cycle de contrôle. Le problème se situe très probablement sur la sortie réseau de ce serveur ; les résultats ont été ignorés et aucune installation n’a été déclarée hors service.',
        'stopped_title' => 'Moteur de surveillance arrêté',
        'stopped_body_scheduler' => 'Le battement du planificateur s’est interrompu (dernier battement : :since). L’évaluation de l’obsolescence est suspendue ; vérifiez le planificateur.',
        'stopped_body_worker' => 'Le worker de file d’attente ne traite plus les tâches de contrôle. L’évaluation de l’obsolescence est suspendue ; vérifiez le worker de la file « :queue ».',
        'tls_title' => 'Certificat bientôt expiré',
        'tls_body' => '{0} Le certificat de :domain expire aujourd’hui (:date).|{1} Le certificat de :domain expire dans :days jour (:date).|[2,*] Le certificat de :domain expire dans :days jours (:date).',
    ],
    'heartbeat' => [
        'done' => 'Le signal de vie du moteur de surveillance a été enregistré.',
    ],
    'reconcile' => [
        'done' => ':count signal passif rapproché.|:count signaux passifs rapprochés.',
    ],
    'sync' => [
        'done' => ':count moniteur a été créé.|:count moniteurs ont été créés.',
    ],
    'status' => [
        'state' => 'État',
        'count' => 'Moniteurs',
    ],
];
