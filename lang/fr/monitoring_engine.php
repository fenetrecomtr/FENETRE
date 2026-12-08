<?php

/*
| Moteur de supervision : sorties des commandes.
*/

return [
    'dispatch' => [
        'queued' => ':monitors moniteurs ont été mis en file d’attente pour vérification en :batches lots.',
    ],
    'probe' => [
        'not_found' => 'Aucun moniteur ne correspond à cet identifiant.',
        'queued' => 'La vérification a été mise en file d’attente.',
        'result' => ':domain : :outcome (:latency ms)',
    ],
    'evaluate' => [
        'done' => 'Évaluation terminée : :changed changements d’état, :reminders rappels.',
    ],
    'critical' => [
        'outage_title' => 'Panne généralisée suspectée',
        'outage_body' => ':failed moniteurs sur :total ont échoué lors du même cycle de contrôle. Le problème se situe très probablement sur la sortie réseau de ce serveur ; les résultats ont été ignorés et aucune installation n’a été déclarée hors service.',
        'stopped_title' => 'Moteur de surveillance arrêté',
        'stopped_body_scheduler' => 'Le battement du planificateur s’est interrompu (dernier battement : :since). L’évaluation de l’obsolescence est suspendue ; vérifiez le planificateur.',
        'stopped_body_worker' => 'Le worker de file d’attente ne traite plus les tâches de contrôle. L’évaluation de l’obsolescence est suspendue ; vérifiez le worker de la file de surveillance.',
        'tls_title' => 'Certificat bientôt expiré',
        'tls_body' => 'Le certificat de :domain expire dans :days jours (:date).',
    ],
    'heartbeat' => [
        'done' => 'Le signal de vie du moteur de supervision a été enregistré.',
    ],
    'reconcile' => [
        'done' => ':count signaux passifs rapprochés.',
    ],
    'sync' => [
        'done' => ':count moniteurs ont été créés.',
    ],
    'status' => [
        'state' => 'État',
        'count' => 'Moniteurs',
    ],
];
