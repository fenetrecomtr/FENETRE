<?php

/*
| Genel site işletimi: zamanlanmış yayın, form bildirimi (e-posta + panel) ve bakım komutları.
*/

return [
    'commands' => [
        'published' => 'Publiés : :published ; en échec : :failed.',
        'pruned' => 'Supprimés. Envois de formulaire : :forms ; lignes de compteur 404 : :hits.',
        'pruned_cache' => 'Supprimés. Fichiers du cache de pages : :files ; lignes de cache expirées : :rows.',
    ],
    'scheduled_failed' => [
        'title' => 'Échec de la publication planifiée',
        'body' => '« :title » n’a pas pu être publié à l’heure prévue : :reason',
    ],
    'mail' => [
        'subject' => '[:brand] Nouvel envoi : :form',
        'title' => 'Nouvel envoi : :form',
        'field' => 'Champ',
        'value' => 'Valeur',
        'reference' => 'Référence : :reference',
        'intro' => 'Un nouvel envoi a été reçu depuis votre site : :form.',
        'fields' => [
            'name' => 'Nom',
            'email' => 'E-mail',
            'phone' => 'Téléphone',
            'company' => 'Société',
            'subject' => 'Objet',
            'received' => 'Reçu le',
            'language' => 'Langue',
            'source' => 'Page d’origine',
        ],
        'sections' => [
            'details' => 'Détails de l’envoi',
            'message' => 'Message',
        ],
        'open' => 'Afficher dans le panneau',
        'reply_hint' => 'Si vous répondez à cet e-mail, votre réponse est envoyée directement à l’expéditeur.',
        'notice' => 'Ce message a été envoyé selon les paramètres de notification des formulaires de votre site.',
    ],
    'panel' => [
        'title' => 'Nouvel envoi : :form',
        'body' => 'Référence : :reference',
    ],
    'audit_links' => [
        'clean' => 'Aucun lien interne cassé.',
        'found' => ':count lien interne cassé trouvé.|:count liens internes cassés trouvés.',
        'content' => 'Contenu',
        'locale' => 'Langue',
        'link' => 'Lien',
        'notification_title' => 'Liens internes cassés détectés',
        'notification_body' => 'L’audit hebdomadaire a détecté des liens internes cassés (:count) ; exécutez la commande `site:audit-links` pour le détail.',
    ],
];
