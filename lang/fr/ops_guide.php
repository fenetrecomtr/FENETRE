<?php

/*
| Guide d’installation de l’opérateur : la page du panneau d’administration, la sortie de `php artisan ops:guide` et la copie dans blueprints utilisent ces textes.
| Aucune valeur secrète n’y figure : uniquement des noms de clés, des commandes et des étapes.
*/

return [
    'navigation' => 'Guide d’Installation',
    'title' => 'Guide d’Installation de l’Opérateur',
    'description' => 'Clés d’environnement, URL des fournisseurs, commandes de vérification, gestion des processus, sauvegardes, gestion des clés et liste de contrôle finale pour une installation en production.',
    'page' => [
        'command_hint' => 'Le même contenu dans le terminal : :command',
    ],
    'command' => [
        'invalid_locale' => 'Langue non prise en charge : :locale',
        'invalid_format' => 'Format non pris en charge : :format (utilisez markdown ou text)',
        'written' => 'Guide écrit : :path',
        'unwritable' => 'Le fichier du guide n’a pas pu être écrit : :path',
    ],

    'sections' => [
        'requirements' => ['title' => 'Prérequis', 'intro' => 'Ce qui doit être prêt sur le serveur avant de commencer.'],
        'environment' => ['title' => 'Clés d’Environnement', 'intro' => 'Clés à renseigner dans le fichier .env du serveur. Les valeurs restent uniquement sur le serveur ; ce guide n’en contient aucune.'],
        'webhooks' => ['title' => 'URL des Fournisseurs', 'intro' => 'URL de rappel à enregistrer dans les interfaces des fournisseurs de paiement, d’e-mail et de SMS.'],
        'verification' => ['title' => 'Commandes de Vérification', 'intro' => 'Exécutez-les dans l’ordre après avoir saisi les clés ; aucune n’affiche de valeur.'],
        'processes' => ['title' => 'Processus, Planificateur et Serveur Web', 'intro' => 'Les workers de file d’attente, le planificateur et le canal temps réel fonctionnent sous Supervisor ; les modèles se trouvent dans le répertoire deploy du dépôt.'],
        'backups' => ['title' => 'Sauvegardes', 'intro' => 'La sauvegarde de nuit est lancée par le planificateur ; la vérification de restauration s’exécute chaque semaine.'],
        'keys' => ['title' => 'Gestion des Clés', 'intro' => 'Création, conservation et rotation de la clé d’application, des clés de signature des licences et de la clé de chiffrement des sauvegardes.'],
        'security' => ['title' => 'En-têtes de Sécurité et Fichiers de Découverte', 'intro' => 'Décisions concernant la politique de sécurité du contenu, security.txt, ads.txt et le fichier de vérification Android.'],
        'checklist' => ['title' => 'Liste de Contrôle avant Mise en Ligne', 'intro' => 'N’ouvrez pas le site au public tant que chaque point n’est pas validé.'],
    ],

    'requirements' => [
        'extensions' => 'Extensions PHP requises : :list.',
        'steps' => [
            'PHP 8.5, MySQL 8.4 (8.0.16 au minimum), Nginx avec PHP-FPM, Supervisor, Node.js et Chromium (pour les factures PDF) doivent être installés.',
            'Préparez un seul nom de domaine et un certificat HTTPS valide ; l’application s’exécute depuis des répertoires de versions (releases, shared, current).',
            'Aucune valeur secrète n’est écrite dans le dépôt, dans un paquet ou dans ce guide ; les secrets se trouvent uniquement dans le fichier .env du serveur (droits 0640).',
            'Lors de la première installation, copiez le modèle deploy/env.production.example en .env et renseignez les groupes ci-dessous.',
        ],
    ],

    'env' => [
        'app' => ['title' => 'Application', 'note' => 'Identité et adresse. APP_KEY est générée une seule fois. TRUSTED_PROXIES est obligatoire derrière Nginx ; un joker qui fait confiance à tous les proxys est refusé. TRUSTED_HOST_ALIASES liste les noms d’hôte (séparés par des virgules) acceptés en plus d’APP_URL et de l’adresse du site ; les sous-domaines ne sont pas approuvés automatiquement.'],
        'database' => ['title' => 'Base de Données', 'note' => 'Une base MySQL et un utilisateur réservés à cette application. Le nom d’une base de test est refusé en production.'],
        'mail' => ['title' => 'E-mail (SMTP)', 'note' => 'E-mails sortants. Le pilote log est refusé en production. Les identifiants peuvent aussi être saisis, chiffrés, dans le panneau.'],
        'imap' => ['title' => 'Boîte de Retour (IMAP)', 'note' => 'La boîte qui lit les messages de rebond et de plainte. Si l’hôte et l’utilisateur sont vides, la boîte est considérée comme désactivée.'],
        'sms' => ['title' => 'SMS (NetGSM et Twilio)', 'note' => 'Les numéros turcs passent par NetGSM. SMS_INTERNATIONAL_DRIVER gère les numéros à l’étranger. En production, SMS_DRIVER doit valoir auto.'],
        'iyzico' => ['title' => 'iyzico', 'note' => 'Paiements en livres turques. Lors de la mise en ligne, faites pointer IYZICO_BASE_URL vers l’adresse de production. IYZICO_SERVER_IP est l’adresse de sortie du serveur déclarée auprès du fournisseur.'],
        'stripe' => ['title' => 'Stripe et Mode Production', 'note' => 'Paiements en euros et en dollars. N’activez BILLING_LIVE_MODE qu’une fois les clés de production saisies ; billing:check-config échoue si le type de clé et le mode ne correspondent pas.'],
        'reverb' => ['title' => 'Canal Temps Réel (Reverb)', 'note' => 'Notifications du panneau et tableau en direct. Les navigateurs se connectent via Nginx avec REVERB_HOST et REVERB_PORT ; le processus Reverb écoute en local sur les valeurs REVERB_SERVER_*.'],
        'meilisearch' => ['title' => 'Recherche (Meilisearch)', 'note' => 'En production, SCOUT_DRIVER doit valoir meilisearch. Gardez la clé uniquement sur le serveur ; le pilote de base de données suffit en développement.'],
        'turnstile' => ['title' => 'Vérification Anti-Robot (Turnstile)', 'note' => 'Utilisée dans les formulaires et les pages de paiement. Ses origines doivent être ajoutées à la politique de sécurité du contenu (voir le groupe CSP).'],
        'pdf' => ['title' => 'Génération de PDF (Chromium)', 'note' => 'Les factures PDF sont produites avec Chromium. Indiquez ici les chemins si les programmes ne sont pas dans le PATH. Les conteneurs sans utilisateur root peuvent exiger LARAVEL_PDF_NO_SANDBOX.'],
        'secrets' => ['title' => 'Clés de Sauvegarde et de Licence', 'note' => 'La clé de chiffrement des sauvegardes et le répertoire des clés de signature des licences. Tous se trouvent hors du répertoire de version, lisibles uniquement par l’utilisateur du service.'],
        'csp' => ['title' => 'Politique de Sécurité du Contenu', 'note' => 'Le panneau et le site public ont des modes distincts : enforce, report-only ou off. Séparez les origines supplémentaires par des virgules. Les origines d’un Turnstile configuré et du fournisseur de paiement actif sont ajoutées automatiquement.'],
    ],

    'webhooks' => [
        'note' => 'Les URL sont construites à partir de l’adresse racine de cette installation. La vérification de signature est obligatoire sur chaque point d’accès ; saisissez les secrets partagés à l’identique chez le fournisseur et dans le fichier .env.',
        'iyzico' => 'Notification de paiement iyzico',
        'stripe' => 'Notification d’événement Stripe (secret de signature STRIPE_WEBHOOK_SECRET)',
        'mailgun' => 'Événements de livraison et de rebond Mailgun (COMMS_HOOK_MAILGUN_SIGNING_KEY)',
        'postmark' => 'Événements de livraison et de rebond Postmark (COMMS_HOOK_POSTMARK_TOKEN)',
        'twilio' => 'Rapport de livraison SMS Twilio (les rapports NetGSM sont récupérés par le planificateur, aucune URL n’est nécessaire)',
        'support_inbound' => 'Boîte de réception du support : messages transmis par le fournisseur de messagerie (l’identifiant de la boîte est affiché dans le panneau)',
        'csp_report' => 'Rapports de violation de la politique de sécurité envoyés par les navigateurs (votre propre serveur ; rien à enregistrer)',
    ],

    'blocks' => [
        'verification' => 'Ordre recommandé :',
        'processes' => 'Modèles du dépôt (remplacez les paramètres fictifs selon votre serveur) :',
        'backups' => 'Commandes :',
        'keys' => 'Commandes :',
    ],
    'commands' => [
        'env_check' => 'Valide le fichier .env de production (clés obligatoires, droits, ports, extensions)',
        'billing_check' => 'Vérifie les clés des fournisseurs de paiement, le mode production ou test, les pages de conditions et de confidentialité dans les cinq langues et l’origine de redirection',
        'health' => 'Exécute les contrôles de santé : base de données, file d’attente, planificateur, disque, etc.',
        'license_keys' => 'Vérifie que les clés de signature des licences existent et peuvent être déchiffrées',
        'backup_verify' => 'Restaure la dernière sauvegarde dans une base de vérification vide et contrôle les totaux',
        'lang_check' => 'Vérifie que les fichiers de traduction des cinq langues sont complets et cohérents',
        'security_txt' => 'Renseigne le contact de security.txt depuis l’e-mail du support et publie le fichier (n’écrit que les champs vides)',
    ],
    'files' => [
        'supervisor' => 'Workers de file d’attente (principal, surveillance, tâches longues) et processus Reverb',
        'cron' => 'Planificateur : schedule:run chaque minute',
        'nginx' => 'Serveur web : HTTPS, en-têtes, fichiers statiques, proxy Reverb',
        'php_fpm' => 'Pool PHP-FPM',
        'php_ini' => 'Réglages PHP de production',
        'env' => 'Modèle d’environnement de production',
        'deploy' => 'Script de déploiement sans interruption',
        'rollback' => 'Retour à la version précédente',
        'keys_setup' => 'Script qui installe les clés de signature des licences dans le répertoire persistant',
    ],
    'backup_commands' => [
        'backup' => 'Crée une sauvegarde de la base et des fichiers (le planificateur la lance chaque nuit vers 02:10)',
        'prune' => 'Liste les anciennes sauvegardes selon la politique de conservation (retirez l’option pour les supprimer)',
        'verify' => 'Restaure une sauvegarde dans la base de vérification et la contrôle (planifié chaque semaine)',
        'restore' => 'Restaure une sauvegarde dans une base cible ; l’écriture sur la base en production exige des options de confirmation supplémentaires',
    ],
    'key_commands' => [
        'generate' => 'Génère une nouvelle paire de clés de signature des licences',
        'status' => 'Liste les clés actives et retirées',
        'rotate' => 'Bascule vers une nouvelle clé ; l’ancienne reste valide pendant la transition',
        'retire' => 'Retire la clé indiquée',
        'reencrypt' => 'Rechiffre toutes les données chiffrées après une rotation de APP_KEY (d’abord en simulation)',
    ],

    'processes_notes' => [
        'heading' => 'Remarques sur les Processus',
        'steps' => [
            'Le worker principal traite les files critical, messages, webhooks, default et low dans cet ordre ; la surveillance et les tâches longues ont leurs propres workers.',
            'Le planificateur ne demande qu’une seule ligne cron ; ops:health s’exécute chaque minute et prouve aussi que le planificateur fonctionne.',
            'Redémarrez les workers après chaque déploiement ; sinon ils continuent d’exécuter l’ancien code.',
            'HSTS n’a qu’une seule source, Nginx ; l’en-tête HSTS envoyé par l’application est masqué.',
        ],
    ],
    'backups_notes' => [
        'heading' => 'Remarques sur les Sauvegardes',
        'steps' => [
            'BACKUP_ENCRYPTION_KEY est obligatoire en production et doit aussi être conservée dans un lieu sûr distinct ; en cas de perte, les sauvegardes chiffrées ne peuvent plus être ouvertes.',
            'BACKUP_DIRECTORY se trouve hors du répertoire de l’application et n’est accessible qu’à l’utilisateur du service.',
            'Ne faites confiance à une sauvegarde qu’une fois sa vérification de restauration réussie ; suivez le résultat dans le panneau, sur la page État du Système.',
        ],
    ],
    'keys_notes' => [
        'heading' => 'Remarques sur les Clés',
        'steps' => [
            'Lors de la rotation de APP_KEY, ajoutez l’ancienne valeur à APP_PREVIOUS_KEYS afin que les données chiffrées restent lisibles. Ne la retirez qu’une fois licensing:keys:reencrypt terminé sans erreur.',
            'Les clés privées de signature des licences se trouvent dans un répertoire persistant hors du répertoire de version (deploy/scripts/keys-setup.sh). Ne transmettez la clé publique au produit que pendant le processus de publication.',
            'Ne placez jamais de clés dans le dépôt, dans un outil de messagerie instantanée ou dans un e-mail ; effectuez immédiatement la rotation de toute clé soupçonnée d’avoir fuité.',
            'Les secrets des fournisseurs de paiement, de SMS et d’e-mail ne se trouvent que dans le fichier .env du serveur ; limitez au strict nécessaire leurs droits dans les interfaces des fournisseurs.',
        ],
    ],

    'security_headers' => [
        'heading' => 'Politique de Sécurité du Contenu (CSP)',
        'steps' => [
            'CSP_PANEL_MODE pour le panneau et CSP_PUBLIC_MODE pour le site public sont en mode enforce par défaut.',
            'Les pages publiques sont mises en cache ; leurs styles en ligne sont donc autorisés par empreinte (hash) ; les pages non mises en cache (support, état, page hors ligne) utilisent un nonce par requête.',
            'Le panneau a besoin de scripts et de styles en ligne à cause de Filament et d’Alpine ; les restrictions object, base, form et frame restent appliquées.',
            'Lorsque vous ajoutez une nouvelle origine externe (Turnstile, fournisseur de paiement), renseignez la clé CSP_EXTRA_* correspondante ; les violations apparaissent dans le journal de sécurité sous csp_violation et sont collectées sur /csp-report.',
        ],
    ],
    'discovery_files' => [
        'heading' => 'Fichiers de Découverte',
        'steps' => [
            'security.txt : php artisan ops:security-txt:enable renseigne le contact à partir de l’e-mail du support des Paramètres Généraux, fixe l’expiration à moins d’un an et active le fichier. Modifiez-le ensuite sur la page SEO, sous Paramètres ; les administrateurs sont prévenus avant l’expiration.',
            'ads.txt et app-ads.txt sont volontairement désactivés : ce site n’affiche aucune publicité et n’autorise aucun vendeur publicitaire. Les points d’accès renvoient 404 au lieu de publier un fichier vide ; activez-les sur la page SEO lorsque la publicité démarre.',
            'assetlinks.json : saisissez le nom de paquet et l’empreinte de signature de l’application Android (TWA) dans les paramètres PWA ; le point d’accès ne renvoie du contenu que si les deux sont renseignés. Récupérez l’empreinte dans la Play Console, à la page de signature de l’application.',
        ],
    ],

    'checklist' => [
        'heading' => 'Liste de Contrôle',
        'steps' => [
            'ops:env:check --extensions --strict ne signale ni erreur ni avertissement.',
            'billing:check-config est propre ; un vrai paiement par carte et un remboursement ont été essayés avec iyzico et Stripe.',
            'Les URL de rappel des fournisseurs sont enregistrées et un événement de test de chacun apparaît dans la liste Événements de Paiement.',
            'Un e-mail de test a été envoyé par SMTP et un SMS de test via NetGSM, et la boîte IMAP a traité un message de rebond.',
            'Reverb fonctionne et une notification du panneau arrive instantanément. Les index Meilisearch sont construits et la recherche renvoie des résultats.',
            'Une facture PDF peut être produite avec Chromium.',
            'Les workers Supervisor et cron fonctionnent ; la page État du Système est au vert.',
            'La sauvegarde de nuit a été effectuée et sa vérification de restauration a réussi ; la clé de chiffrement est conservée séparément.',
            'Les clés de signature des licences sont installées dans le répertoire persistant (licensing:keys:check).',
            'Le journal de sécurité ne contient aucune nouvelle entrée csp_violation ; toutes les pages publiques s’ouvrent sans erreur CSP dans la console du navigateur.',
            'security.txt est activé et valide ; robots.txt, le plan du site et le manifeste affichent le bon domaine.',
            'Une fois le premier compte administrateur créé, les lignes ADMIN_EMAIL et ADMIN_PASSWORD ont été supprimées du fichier .env.',
            'Le bandeau de consentement enregistre seulement le choix du visiteur ; aucun script n’en dépend actuellement. Si un script de suivi est ajouté au site, la vérification du consentement doit être intégrée à ce script.',
            'Les pages de conditions et de confidentialité sont publiées dans chaque langue (le consentement au paiement y renvoie) et la redirection vers le fournisseur fonctionne dans le navigateur sans violation CSP.',
        ],
    ],
];
