<?php

/*
| Contenu d’amorçage du site public : pages d’accueil, ERP, CRM et à propos, FAQ, légendes d’images, auteur et taxonomie du blog.
| Écrit une seule fois par `CmsContentSeeder` à la première installation ; ensuite le contenu se modifie dans le panneau.
| Les repères `[[page]]` deviennent l’adresse des pages système, `:brand` le nom de la marque (issu des paramètres).
*/

return [
    'images' => [
        'home_overview' => 'Représentation schématique de l’écran du tableau de bord',
        'erp_overview' => 'Représentation schématique de la liste des ventes et du tableau de bord de l’ERP',
        'crm_overview' => 'Représentation schématique de la fiche client du CRM',
        'portals' => 'Représentation schématique de la page d’accueil du portail client et partenaire',
        'reports' => 'Représentation schématique d’un écran de rapports et de graphiques',
        'erp_sales' => 'Représentation schématique de la liste des documents de vente',
        'erp_stock' => 'Représentation schématique du tableau des mouvements de stock',
        'crm_activities' => 'Représentation schématique du tableau des activités et des tâches',
        'crm_portals' => 'Représentation schématique de la page d’accueil du portail partenaire',
    ],

    'home' => [
        'seo_title' => 'Logiciel ERP et CRM : une plateforme auto-hébergée',
        'summary' => 'Réunissez ventes, stocks, finances et relation client sur une plateforme. ERP et CRM sur votre propre serveur, en 5 langues et plusieurs devises.',
        'hero' => [
            'badge' => 'ERP et CRM auto-hébergés',
            'title' => 'Pilotez toute votre entreprise depuis une seule plateforme',
            'subtitle' => 'Ventes, stocks, finances, relation client et partenaires au même endroit. Vous installez le logiciel sur votre propre serveur et gardez la maîtrise de vos données.',
            'primary' => 'Consulter les tarifs',
            'secondary' => 'Nous contacter',
            'image_alt' => 'Représentation schématique de l’écran du tableau de bord',
        ],
        'stats' => [
            'title' => 'La plateforme en chiffres',
            'items' => [
                ['value' => '5', 'label' => 'Portails distincts'],
                ['value' => '5', 'label' => 'Langues d’interface'],
                ['value' => '4', 'label' => 'Devises'],
            ],
        ],
        'features' => [
            'title' => 'Tout ce dont votre entreprise a besoin',
            'intro' => 'L’essentiel du travail quotidien s’appuie sur le même socle ; vous n’avez pas à transférer des données d’un outil à l’autre.',
            'items' => [
                ['title' => 'Gestion des clients et des partenaires', 'text' => 'Clients, partenaires et fournisseurs partagent un même registre ; contacts, échanges et tâches se rassemblent sur la fiche.'],
                ['title' => 'De la vente à l’encaissement', 'text' => 'Devis, commande, bon de livraison, facture et paiement suivent une même chaîne ; chaque document est numéroté et conserve son historique.'],
                ['title' => 'Stocks et entrepôts', 'text' => 'Entrepôts, lots, inventaires, transferts et réservations au même endroit ; un mouvement de stock n’est jamais supprimé, une correction est une nouvelle écriture.'],
                ['title' => 'Un portail pour chaque intervenant', 'text' => 'Vos clients, partenaires, fournisseurs et équipes de terrain disposent chacun de leur propre accès et ne voient que leurs données.'],
                ['title' => 'Plusieurs langues et devises', 'text' => 'L’interface existe en turc, anglais, allemand, français et néerlandais ; les prix se gèrent en livres turques, dollars, euros et livres sterling.'],
                ['title' => 'Sécurité et traçabilité', 'text' => 'Droits par rôle, authentification en deux étapes et journaux d’activité montrent qui a fait quoi et quand.'],
            ],
        ],
        'steps' => [
            'title' => 'Comment ça marche',
            'items' => [
                ['title' => 'Choisir une offre et des modules', 'text' => 'Retenez l’offre adaptée, puis ajoutez des modules comme la production, la comptabilité ou les ressources humaines quand vous en avez besoin.'],
                ['title' => 'Installer sur votre propre serveur', 'text' => 'Transférez le paquet sur votre hébergement ; l’assistant d’installation vous guide pour la base de données, l’administrateur et la langue.'],
                ['title' => 'Activer la licence', 'text' => 'La clé de licence est liée à votre nom de domaine et les modules achetés s’activent automatiquement.'],
                ['title' => 'Travailler et rester à jour', 'text' => 'Les nouvelles versions s’installent en un clic depuis l’espace d’administration ; une sauvegarde est faite au préalable et la mise à jour est annulée en cas de problème.'],
            ],
        ],
        'split_a' => [
            'title' => 'Un accès distinct pour chaque intervenant',
            'text' => 'Administrateurs, partenaires, clients, fournisseurs et équipes de terrain travaillent sur la même base de code sans jamais voir les données des autres. Chaque portail a son propre écran de connexion et son identité visuelle.',
            'bullets' => [
                'Les partenaires gèrent leurs propres clients et sous-partenaires',
                'Les clients suivent leurs commandes, factures et interventions',
                'Les équipes de terrain suivent tâches et visites depuis leur téléphone',
            ],
            'cta' => 'Découvrir le CRM',
        ],
        'split_b' => [
            'title' => 'Rapports et recherche instantanée',
            'text' => 'Le tableau de bord montre l’état de l’activité d’un coup d’œil. Quand il faut entrer dans le détail, les filtres, les exports et la recherche globale prennent le relais.',
            'bullets' => [
                'Filtres multicritères et filtres enregistrés dans chaque liste',
                'Les rapports longs sont préparés en arrière-plan',
                'Recherche instantanée dans tous les enregistrements avec Ctrl+K ou Cmd+K',
            ],
            'cta' => 'Découvrir l’ERP',
        ],
        'gallery' => ['title' => 'Aperçu de la plateforme'],
        'modules' => [
            'title' => 'Des modules qui suivent votre croissance',
            'intro' => 'Les fonctions de base sont incluses dans chaque licence. Vous activez des domaines comme la production, la comptabilité ou les ressources humaines avec des modules distincts ; les données d’un module ne sont jamais supprimées lorsque vous le désactivez.',
        ],
        'posts' => ['title' => 'Dernières actualités du blog'],
        'faq' => [
            'title' => 'Questions fréquentes',
            'intro' => 'Les questions que l’on nous pose le plus souvent sur l’installation, la licence et l’usage quotidien.',
        ],
        'cta' => [
            'title' => 'Prêt à essayer sur votre propre serveur ?',
            'text' => 'Décrivez-nous vos besoins et nous définirons ensemble l’offre et les étapes d’installation qui vous conviennent.',
            'primary' => 'Nous contacter',
            'secondary' => 'Consulter les tarifs',
        ],
    ],

    'erp' => [
        'seo_title' => 'Logiciel ERP : ventes, stocks et finances réunis',
        'summary' => 'Gérez devis, commandes, factures, stocks et bases financières dans un seul ERP. Documents numérotés, écritures immuables, données sur votre propre serveur.',
        'hero' => [
            'badge' => 'ERP',
            'title' => 'L’ossature : ventes, stocks et finances',
            'subtitle' => 'Vos documents restent ordonnés, vos écritures inchangées et vos données sur votre propre serveur. Pilotez l’activité quotidienne depuis un seul écran.',
            'primary' => 'Consulter les tarifs',
            'secondary' => 'Nous contacter',
        ],
        'intro' => [
            'eyebrow' => 'Pourquoi cet ERP ?',
            'title' => 'Des documents ordonnés, des écritures immuables',
            'text' => 'Chaque document traverse des étapes définies, du brouillon à la comptabilisation. Un document comptabilisé n’est jamais modifié ; la correction passe par une annulation et une écriture inverse, si bien que l’historique reste toujours vérifiable.',
        ],
        'features' => [
            'title' => 'Ce que couvre l’ERP',
            'intro' => 'Ces domaines sont inclus dans l’offre de base ; les modules complémentaires viennent s’y ajouter.',
            'items' => [
                ['title' => 'Documents de vente', 'text' => 'Devis, commandes, bons de livraison, factures et retours, avec circuits de validation et numérotation sans trou.'],
                ['title' => 'Achats', 'text' => 'Commandes fournisseurs, réception des marchandises et retours d’achat évoluent avec le stock.'],
                ['title' => 'Stocks et entrepôts', 'text' => 'Plusieurs entrepôts, gestion des lots et des unités, inventaires, transferts et réservations.'],
                ['title' => 'Catalogue produits', 'text' => 'Produits, variantes et unités de mesure dans un seul catalogue ; les règles de prix peuvent varier selon le partenaire.'],
                ['title' => 'Bases financières', 'text' => 'Mouvements de caisse et de banque, TVA et comptes clients ; les soldes sont toujours calculés à partir des mouvements.'],
                ['title' => 'Rapports', 'text' => 'Rapports prêts à l’emploi, filtres et exports ; les rapports longs sont préparés en arrière-plan.'],
                ['title' => 'Validations et notifications', 'text' => 'Les éléments à valider parviennent à la bonne personne ; les notifications arrivent dans l’application et par e-mail.'],
                ['title' => 'Recherche instantanée', 'text' => 'Retrouvez clients, documents et produits dans un seul champ avec Ctrl+K ou Cmd+K.'],
            ],
        ],
        'split_a' => [
            'title' => 'Une seule chaîne du devis au paiement',
            'text' => 'Les documents de vente découlent les uns des autres : le devis devient commande, la commande bon de livraison, le bon de livraison facture. Vous ne ressaisissez jamais les mêmes informations.',
            'bullets' => [
                'Une série de numéros distincte pour chaque type de document',
                'Les documents soumis à validation vont à la personne habilitée',
                'Un document comptabilisé ne change pas ; l’annulation passe par une écriture inverse',
                'Relances de paiement et liens de paiement',
            ],
            'cta' => 'Consulter les tarifs',
        ],
        'split_b' => [
            'title' => 'Les mouvements de stock sont toujours traçables',
            'text' => 'Le stock n’est pas un chiffre dans une colonne mais la somme des mouvements. C’est pourquoi chaque unité peut montrer d’où elle vient et où elle est allée.',
            'bullets' => [
                'Suivi par entrepôt, lot et numéro de série',
                'Les écarts d’inventaire se corrigent par un mouvement distinct',
                'Transferts entre entrepôts et réservations',
                'Alertes de stock minimum',
            ],
            'cta' => 'Voir les modules',
        ],
        'steps' => [
            'title' => 'La chaîne de vente',
            'items' => [
                ['title' => 'Devis', 'text' => 'Le devis destiné au client est établi avec le prix, l’échéance et la durée de validité.'],
                ['title' => 'Commande', 'text' => 'Un devis validé devient commande en un clic et le stock est réservé.'],
                ['title' => 'Bon de livraison', 'text' => 'L’expédition est enregistrée par un bon de livraison et sort du stock.'],
                ['title' => 'Facture', 'text' => 'La facture est créée à partir du bon de livraison ; taxe et devise sont inscrites dans le document.'],
                ['title' => 'Paiement', 'text' => 'Le règlement est rapproché de la facture ; le solde client est calculé à partir des mouvements.'],
            ],
        ],
        'gallery' => ['title' => 'Exemples d’écrans de l’ERP'],
        'callout' => [
            'title' => 'Fonctionne sur votre propre serveur',
            'body' => 'L’ERP s’installe sur votre hébergement et vos données restent chez vous. La clé de licence ne dialogue avec le serveur de licences que pour l’activation et les mises à jour ; si le serveur est injoignable, le logiciel continue de fonctionner pendant une durée limitée sur la dernière vérification.',
        ],
        'cta' => [
            'title' => 'Évaluez l’ERP à l’aune de vos propres processus',
            'text' => 'Décrivez votre façon de travailler et voyons ensemble quelle offre et quels modules conviennent.',
            'primary' => 'Nous contacter',
            'secondary' => 'Consulter les tarifs',
        ],
    ],

    'crm' => [
        'seo_title' => 'Logiciel CRM : clients, partenaires et support',
        'summary' => 'Fiche client, échanges, tâches, portail partenaire et tickets de support dans un seul CRM, sur les mêmes enregistrements que ventes et finances.',
        'hero' => [
            'badge' => 'CRM',
            'title' => 'Connaître chaque client dans un seul enregistrement',
            'subtitle' => 'Qui a dit quoi et quand, quel devis est ouvert, quel paiement est en attente ? Les réponses se trouvent sur la fiche client, dans le même enregistrement que les ventes et les finances.',
            'primary' => 'Consulter les tarifs',
            'secondary' => 'Nous contacter',
        ],
        'intro' => [
            'eyebrow' => 'Source unique',
            'title' => 'CRM et ERP partagent le même client',
            'text' => 'Les informations client sont saisies une seule fois. Celui qui établit un devis, émet une facture ou traite un ticket de support voit le même enregistrement à jour.',
        ],
        'features' => [
            'title' => 'Ce que couvre le CRM',
            'intro' => 'Les outils nécessaires à la relation client au quotidien sont inclus dans l’offre de base.',
            'items' => [
                ['title' => 'Fiche client', 'text' => 'Solde, documents ouverts, échanges et notes se rassemblent sur une seule fiche.'],
                ['title' => 'Contacts et adresses', 'text' => 'Un client peut avoir plusieurs interlocuteurs, adresses et canaux de communication.'],
                ['title' => 'Activités et tâches', 'text' => 'Consignez échanges, appels et visites, et attribuez les relances aux responsables sous forme de tâches.'],
                ['title' => 'Gestion des partenaires', 'text' => 'Partenaires et sous-partenaires gèrent leurs propres clients depuis un portail distinct.'],
                ['title' => 'Tickets de support', 'text' => 'Regroupez les demandes des clients dans des files, attribuez-les et suivez les délais de résolution.'],
                ['title' => 'Outils de communication', 'text' => 'L’envoi d’e-mails et de SMS, les modèles et les campagnes se pilotent depuis la fiche client.'],
            ],
        ],
        'split_a' => [
            'title' => 'De l’échange à la tâche : rien ne se perd',
            'text' => 'Chaque interaction est enregistrée sur la fiche client. Ce qui demande un suivi est attribué comme tâche et apparaît dans la liste du responsable.',
            'bullets' => [
                'Historique des activités sur une frise chronologique',
                'Tâches et calendrier au même endroit',
                'Alerte de doublon client lors de la saisie',
                'Un responsable désigné pour chaque client',
            ],
            'cta' => 'Découvrir l’ERP',
        ],
        'split_b' => [
            'title' => 'Portails clients et partenaires',
            'text' => 'Vos clients consultent commandes, factures et interventions depuis leur propre accès. Les partenaires gèrent leurs propres clients et sous-partenaires.',
            'bullets' => [
                'Connexion par numéro de téléphone ou adresse e-mail',
                'Chaque portail a sa propre identité visuelle et son écran de connexion',
                'Aucun accès aux données d’un autre portail',
                'Règles de prix et de remise propres à chaque partenaire',
            ],
            'cta' => 'Voir les modules',
        ],
        'gallery' => ['title' => 'Exemples d’écrans du CRM'],
        'callout' => [
            'title' => 'De la demande de métré à la commande',
            'body' => 'Avec le module Demandes de métré, un partenaire prend les mesures sur site et saisit la demande ; elle devient un brouillon de devis puis, une fois validée, une commande.',
        ],
        'cta' => [
            'title' => 'Mettez de l’ordre dans votre relation client',
            'text' => 'Parlez-nous de votre fichier clients actuel et de votre façon de travailler, et nous planifierons la transition ensemble.',
            'primary' => 'Nous contacter',
            'secondary' => 'Consulter les tarifs',
        ],
    ],

    'about' => [
        'seo_title' => 'À propos : ERP et CRM sur votre propre serveur',
        'summary' => 'Nous développons un ERP et un CRM sous licence, hébergés sur votre propre serveur et mis à jour régulièrement. Découvrez nos principes.',
        'story' => [
            'body' => '<p>:brand est un logiciel ERP et CRM conçu pour que les entreprises gèrent au même endroit ventes, stocks, finances et relation client. Nous proposons le produit non pas comme un abonnement cloud, mais comme une application sous licence que vous installez sur votre propre serveur.</p><h2>Pourquoi votre propre serveur ?</h2><p>Pour beaucoup d’entreprises, les données clients et financières sont le bien le plus précieux. En installant le logiciel sur votre propre hébergement, vous décidez où se trouvent les données, qui y accède et quand elles sont sauvegardées. Le serveur de licences n’intervient que pour vérifier la clé et fournir les mises à jour.</p><h2>Notre façon de travailler</h2><p>Nous avons conçu le produit comme un socle complété par des modules sous licence distincte. Vous démarrez petit et ajoutez des domaines comme la production, la comptabilité ou les ressources humaines à mesure que vos besoins grandissent. L’interface est publiée en cinq langues, et chaque traduction est rédigée et relue pour des lecteurs de langue maternelle.</p><p>Nous présentons ouvertement les prix, le périmètre et les étapes d’installation sur la <a href="[[pricing]]">page des tarifs</a>. Pour toute question, n’hésitez pas à <a href="[[contact]]">nous écrire</a>.</p>',
        ],
        'principles' => [
            'title' => 'Nos principes',
            'items' => [
                ['title' => 'Vos données vous appartiennent', 'text' => 'Vos données restent sur votre serveur ; l’export et la sauvegarde sont entre vos mains.'],
                ['title' => 'Des textes naturels dans chaque langue', 'text' => 'Les textes turcs, anglais, allemands, français et néerlandais sont rédigés pour ne pas sonner comme des traductions.'],
                ['title' => 'Une licence transparente', 'text' => 'Les modules inclus dans une licence et ce que vous payez sont clairs dès le départ.'],
                ['title' => 'Des mises à jour sûres', 'text' => 'Une sauvegarde est faite avant chaque mise à jour et la version précédente est restaurée si la vérification échoue.'],
            ],
        ],
        'cta' => [
            'title' => 'Travaillons ensemble',
            'text' => 'Partagez vos processus et vos attentes, et nous définirons ensemble la mise en place qui vous convient.',
            'primary' => 'Nous contacter',
            'secondary' => 'Consulter les tarifs',
        ],
    ],

    'faq' => [
        'group_name' => 'Questions générales',
        'items' => [
            [
                'question' => 'Comment le logiciel s’installe-t-il ?',
                'answer' => '<p>Vous transférez le paquet sur votre hébergement et ouvrez l’assistant d’installation dans le navigateur. L’assistant vérifie les prérequis système et demande pas à pas la base de données, le compte administrateur et la langue. Aucune connaissance de la ligne de commande n’est nécessaire.</p>',
            ],
            [
                'question' => 'Où mes données sont-elles stockées ?',
                'answer' => '<p>Les données sont conservées dans la base de données et l’espace de fichiers de votre propre serveur. Seuls la clé de licence, le nom de domaine et les informations de version sont échangés avec le serveur de licences.</p>',
            ],
            [
                'question' => 'Comment fonctionne la licence ?',
                'answer' => '<p>La clé de licence est liée à votre nom de domaine lors de la première activation. Le logiciel vérifie régulièrement la licence et conserve le résultat ; si le serveur de licences est momentanément injoignable, il continue de fonctionner sur la dernière vérification.</p>',
            ],
            [
                'question' => 'Comment se font les mises à jour ?',
                'answer' => '<p>La page de mise à jour de l’espace d’administration indique la nouvelle version. L’opération, lancée en un clic, commence par une sauvegarde, vérifie le paquet signé, met à jour les fichiers et la base de données, puis effectue un contrôle de bon fonctionnement. En cas d’échec, la version précédente est restaurée.</p>',
            ],
            [
                'question' => 'Puis-je ajouter des modules plus tard ?',
                'answer' => '<p>Oui. Les fonctions de base sont incluses dans chaque licence ; les modules comme la production, la comptabilité ou les ressources humaines sont sous licence distincte et s’ajoutent à tout moment. Désactiver un module ne supprime pas ses données, et en le réactivant vous reprenez là où vous vous étiez arrêté.</p>',
            ],
            [
                'question' => 'Quelles langues et quelles devises sont prises en charge ?',
                'answer' => '<p>L’interface est disponible en turc, anglais, allemand, français et néerlandais ; chaque utilisateur choisit sa langue dans son profil. Les documents peuvent être établis en livres turques, dollars américains, euros et livres sterling.</p>',
            ],
            [
                'question' => 'Mes clients et partenaires peuvent-ils se connecter ?',
                'answer' => '<p>Oui. Il existe des portails distincts pour les clients, partenaires, fournisseurs et équipes de terrain. Chaque portail a son propre écran de connexion, et les utilisateurs ne voient que leurs propres données.</p>',
            ],
            [
                'question' => 'Puis-je l’utiliser sur téléphone et tablette ?',
                'answer' => '<p>Oui. L’application fonctionne dans le navigateur et peut s’installer comme une application sur un téléphone, une tablette ou un ordinateur. Il n’est pas nécessaire de télécharger une application depuis une boutique.</p>',
            ],
            [
                'question' => 'Peut-on supprimer les factures et autres documents ?',
                'answer' => '<p>Les documents financiers comptabilisés ne sont ni supprimés ni modifiés. Pour corriger une erreur, le document est annulé et une écriture inverse est créée, de sorte que l’historique reste vérifiable.</p>',
            ],
            [
                'question' => 'Comment obtenir une assistance technique ?',
                'answer' => '<p>Vous pouvez ouvrir un ticket de support depuis votre espace client ou <a href="[[contact]]">nous écrire via la page de contact</a>. Les tickets sont suivis dans une file et nous répondons par e-mail.</p>',
            ],
        ],
    ],

    'screens' => [
        'erp_dashboard' => ['caption' => 'Tableau de bord résumant les ventes et les stocks', 'alt' => 'Représentation schématique d’un tableau de bord composé de cartes et de graphiques'],
        'erp_sales' => ['caption' => 'Liste des documents de vente avec statut et montants', 'alt' => 'Représentation schématique d’une liste de documents ligne par ligne'],
        'erp_stock' => ['caption' => 'Tableau des mouvements de stock et de l’état des entrepôts', 'alt' => 'Représentation schématique d’un tableau de stock divisé en colonnes'],
        'crm_customers' => ['caption' => 'Fiche client réunissant solde et échanges', 'alt' => 'Représentation schématique de la fiche client'],
        'crm_activities' => ['caption' => 'Tableau des activités et des tâches', 'alt' => 'Représentation schématique d’un tableau de tâches divisé en colonnes'],
        'general_overview' => ['caption' => 'Tableau de bord résumant le travail quotidien', 'alt' => 'Représentation schématique de l’écran du tableau de bord'],
        'general_portals' => ['caption' => 'Page d’accueil du portail client et partenaire', 'alt' => 'Représentation schématique d’une page d’accueil de portail'],
        'general_reports' => ['caption' => 'Écran de rapports avec graphiques', 'alt' => 'Représentation schématique d’un écran de rapports composé de graphiques et de barres'],
    ],

    'author' => [
        'job_title' => 'Équipe produit et ingénierie',
        'bio' => 'L’équipe qui conçoit le produit partage son expérience des applications ERP et CRM, de la gestion des licences et des processus de mise à jour.',
    ],

    'categories' => [
        'erp_crm' => ['name' => 'ERP et CRM', 'slug' => 'erp-et-crm', 'description' => 'Articles sur la manière de choisir, d’installer et d’utiliser un logiciel ERP et CRM.'],
        'licensing' => ['name' => 'Licences et mises à jour', 'slug' => 'licences-et-mises-a-jour', 'description' => 'Licences, liaison au domaine et mises à jour sûres pour les logiciels hébergés sur votre propre serveur.'],
        'tips' => ['name' => 'Conseils', 'slug' => 'conseils', 'description' => 'Conseils pratiques et listes de contrôle qui facilitent le travail quotidien.'],
    ],

    'tags' => [
        'erp' => ['name' => 'ERP', 'slug' => 'erp'],
        'crm' => ['name' => 'CRM', 'slug' => 'crm'],
        'licensing' => ['name' => 'Licences', 'slug' => 'licences'],
        'updates' => ['name' => 'Mises à jour', 'slug' => 'mises-a-jour'],
        'currency' => ['name' => 'Devises', 'slug' => 'devises'],
        'portals' => ['name' => 'Portails', 'slug' => 'portails'],
        'migration' => ['name' => 'Transition', 'slug' => 'transition'],
    ],
];
