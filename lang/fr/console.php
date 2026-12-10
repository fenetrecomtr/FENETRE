<?php

/*
| Konsol komutlarının (kurtarma, rol, saklama süresi ve panel adresi) çıktı metinleri.
*/

return [
    'account_missing' => 'Aucun compte n’est enregistré avec cette adresse e-mail.',
    'owner_granted' => 'Le compte est désormais un Propriétaire actif ; la configuration de l’authentification multifacteur sera demandée à la première connexion.',
    'mfa_reset' => 'L’authentification multifacteur a été réinitialisée ; le compte devra la configurer de nouveau à la prochaine connexion.',
    'roles_owner_exists' => 'Un Propriétaire existe déjà ; rien n’a été modifié.',
    'roles_no_active' => 'Aucun utilisateur actif : impossible d’attribuer le rôle de Propriétaire. Créez le compte administrateur avec `db:seed --class=AdminUserSeeder`.',
    'roles_migrated' => 'Des rôles ont été attribués à :count compte.|Des rôles ont été attribués à :count comptes.',
    'activity_pruned' => ':count entrée du journal d’activité a été supprimée.|:count entrées du journal d’activité ont été supprimées.',
    'activity_retention_too_short' => 'La durée de conservation est trop courte (au moins :default jours, et au moins :security jours pour les journaux de sécurité) ; aucune entrée n’a été supprimée.',
    'login_attempts_pruned' => ':count tentative de connexion a été supprimée.|:count tentatives de connexion ont été supprimées.',
    'login_attempts_retention_too_short' => 'La durée de conservation est trop courte (au moins :days jours) ; aucune entrée n’a été supprimée.',
    'panel_reset_unsaved' => 'Le paramètre de la base de données n’a pas pu être écrit ; seul le miroir a été réinitialisé. Relancez la commande lorsque la base de données sera de nouveau disponible.',
    'panel_changed' => 'Si vous utilisez le cache des routes, exécutez `php artisan route:cache` ; mettez à jour la ligne Nginx de limitation de connexion pour la nouvelle adresse.',
    'panel_address' => 'Adresse du panneau : :url',
    'panel_login' => 'Page de connexion : :url',
    'panel_out_of_sync' => 'Le paramètre de la base de données diffère ou est illisible (:stored). Synchronisez-le avec `panel:path --sync`.',

    'design' => [
        'adoption_directory' => ':directory (:files vues)',
        'adoption_row' => 'composants :components · balises brutes :raw · styles en ligne :styles',
        'adoption_total' => 'Total des balises brutes et des styles en ligne : :count (objectif 0 ; le reste figure dans la table d’exceptions du test).',
        'tokens_extension' => 'Le nom du fichier doit se terminer par .tokens.json.',
        'tokens_written' => 'Tokens écrits : :path',
    ],
    'lang_add' => [
        'invalid_code' => 'Le code de langue doit comporter 2 ou 3 lettres minuscules (par ex. es).',
        'exists' => 'La langue :code existe déjà.',
        'invalid_name' => 'Le nom de la langue ne peut pas être vide ni contenir de guillemets ou de barres obliques inverses.',
        'invalid_region' => 'Le code de région doit comporter 2 lettres majuscules (par ex. ES).',
        'created' => 'Squelette lang/:code créé.',
        'config_malformed' => 'config/locales.php n’a pas le format attendu ; la langue n’a pas été enregistrée.',
        'config_manual' => 'Ajoutez-la à la main à la liste « supported » de config/locales.php : :entry',
        'registered' => ':entry (:region) a été ajouté à config/locales.php.',
        'config_hint' => 'Ajoutez ceci à la liste « supported » de config/locales.php : :entry',
        'fill_hint' => 'Utilisez Système > Gestion des traductions pour renseigner les valeurs.',
    ],
    'lang_check' => [
        'consistent' => 'Les fichiers de langue sont cohérents.',
        'issues_found' => ':count problème trouvé.|:count problèmes trouvés.',
        'columns' => ['Type', 'Langue', 'Fichier', 'Clé', 'Détail'],
    ],
    'permissions' => [
        'consistent' => 'Le catalogue des autorisations est cohérent.',
        'no_policy' => 'Ressource sans politique : :resource',
        'ungated_page' => 'Page sans contrôle d’autorisation : :class',
        'ungated_widget' => 'Composant sans contrôle d’autorisation : :class',
        'malformed' => 'Autorisation mal formée : :value',
        'duplicate' => 'Une valeur d’autorisation est en double.',
        'not_owner' => 'Autorisation absente du rôle Propriétaire : :value',
        'dead' => 'Autorisation morte (appliquée nulle part) : :value',
    ],
];
