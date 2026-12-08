<?php

/*
| Contenu d’amorçage des profils de modules : le texte de page de chaque module du catalogue. Les prix et le périmètre
| proviennent du catalogue ; seule la description figure ici. `CmsModuleProfileSeeder` l’écrit à la première installation, puis elle se modifie dans le panneau.
*/

return [
    'cta' => [
        'title' => 'Ce module convient-il à votre entreprise ?',
        'text' => 'Décrivez votre façon de travailler et voyons ensemble comment le module s’intègre à vos processus.',
        'primary' => 'Nous contacter',
        'secondary' => 'Consulter les tarifs',
    ],

    'modules' => [
        'production' => [
            'slug' => 'production',
            'headline' => 'Production',
            'tagline' => 'Tout le flux de l’atelier, de l’ordre de fabrication au contrôle qualité.',
            'summary' => 'Ordres de fabrication, nomenclatures, postes de travail, planification de capacité et contrôle qualité. Gestion de production liée au stock.',
            'seo_title' => 'Module Production : ordres, nomenclatures, capacité',
            'body' => '<p>Le module Production gère le flux de l’atelier, de la commande client au produit fini, sur les mêmes enregistrements que le stock. Quel travail passe sur quel poste, avec quelle matière et dans quel ordre, tout se lit dans un seul planning.</p><h2>Ce que vous pouvez faire</h2><ul><li>Définir des nomenclatures et calculer automatiquement les besoins en matières</li><li>Planifier les ordres de fabrication par poste et par capacité</li><li>Saisir la production et les résultats qualité depuis les écrans des postes</li></ul><p>Le module s’appuie sur la gestion de stock de l’offre de base ; les matières consommées et les produits fabriqués sont comptabilisés comme mouvements de stock.</p>',
            'features' => [
                ['title' => 'Ordres de fabrication', 'text' => 'Créez des ordres de fabrication à partir des commandes et suivez leur statut et leur responsable.'],
                ['title' => 'Nomenclatures', 'text' => 'Calculez les besoins en matières à partir de la nomenclature et repérez les manques à l’avance.'],
                ['title' => 'Postes et capacité', 'text' => 'Équilibrez la charge avec un plan par poste et un tableau de capacité.'],
                ['title' => 'Contrôle qualité', 'text' => 'Enregistrez les résultats qualité aux étapes de production et suivez les non-conformités.'],
            ],
        ],
        'service_field' => [
            'slug' => 'service-et-terrain',
            'headline' => 'Service et terrain',
            'tagline' => 'De la demande de service à l’installation, toutes les interventions au même endroit.',
            'summary' => 'Demandes de service, suivi des garanties, visites sur site, dossiers d’installation, pièces détachées et base de connaissances.',
            'seo_title' => 'Module Service et terrain : demandes, garantie, pose',
            'body' => '<p>Le module Service et terrain conduit une demande client jusqu’à l’équipe sur le terrain, puis jusqu’à la facture. L’état de la garantie, les pièces utilisées et le travail réalisé sont réunis dans le même dossier.</p><h2>Ce que vous pouvez faire</h2><ul><li>Gérer les demandes de service par responsable et délai de résolution</li><li>Attribuer visites et missions d’installation au personnel de terrain</li><li>Suivre les garanties et la consommation de pièces détachées</li></ul><p>L’équipe de terrain suit ses tâches depuis son propre portail et depuis son téléphone. Le module utilise les données de stock et de personnel.</p>',
            'features' => [
                ['title' => 'Demandes de service', 'text' => 'Regroupez les demandes dans une file, attribuez-les et suivez le délai de résolution.'],
                ['title' => 'Suivi des garanties', 'text' => 'L’état de la garantie d’un produit apparaît automatiquement dans le dossier de service.'],
                ['title' => 'Visites et installation', 'text' => 'Attribuez visites et missions d’installation à l’équipe et saisissez le résultat sur place.'],
                ['title' => 'Pièces et base de connaissances', 'text' => 'Déduisez les pièces utilisées du stock et conservez les solutions dans une base de connaissances commune.'],
            ],
        ],
        'hr' => [
            'slug' => 'ressources-humaines',
            'headline' => 'Ressources humaines',
            'tagline' => 'Tous les processus du personnel, des congés à la paie.',
            'summary' => 'Congés et heures supplémentaires, pointage et plannings, paie, notes de frais, évaluation, recrutement et gestion des documents.',
            'seo_title' => 'Module RH : congés, pointage et paie',
            'body' => '<p>Le module Ressources humaines ajoute l’organisation du temps de travail et les processus de rémunération au dossier du personnel de l’offre de base. Congés, heures supplémentaires et frais d’un salarié se retrouvent sur la même fiche.</p><h2>Ce que vous pouvez faire</h2><ul><li>Gérer les demandes de congé et d’heures supplémentaires avec un circuit de validation</li><li>Préparer le pointage et les plannings de postes</li><li>Enregistrer les processus de paie et de notes de frais</li></ul><p>Le recrutement, l’évaluation des performances et les documents du personnel font aussi partie du module.</p>',
            'features' => [
                ['title' => 'Congés et heures supplémentaires', 'text' => 'Faites passer les demandes par un circuit de validation et suivez les soldes automatiquement.'],
                ['title' => 'Pointage et plannings', 'text' => 'Gérez les horaires de travail et les plannings depuis un seul endroit.'],
                ['title' => 'Paie et notes de frais', 'text' => 'Menez les calculs de rémunération et les frais du personnel dans des processus enregistrés.'],
                ['title' => 'Recrutement et évaluation', 'text' => 'Suivez les candidats et les périodes d’évaluation dans le même système.'],
            ],
        ],
        'accounting' => [
            'slug' => 'comptabilite',
            'headline' => 'Comptabilité',
            'tagline' => 'Une comptabilité complète en partie double.',
            'summary' => 'Plan comptable, écritures, balance, grand livre, états financiers, clôture de période et rapprochement.',
            'seo_title' => 'Module Comptabilité : plan comptable et grand livre',
            'body' => '<p>Le module Comptabilité construit un grand livre en partie double sur les bases financières de l’offre de base. Les mouvements issus des documents de vente et d’achat sont reportés en écritures.</p><h2>Ce que vous pouvez faire</h2><ul><li>Adapter le plan comptable à votre entreprise</li><li>Saisir les écritures et éditer la balance et le grand livre</li><li>Clôturer les périodes et suivre les rapprochements de comptes</li></ul><p>Aucune écriture ne peut être antidatée dans une période clôturée ; les corrections se font par écriture inverse.</p>',
            'features' => [
                ['title' => 'Plan comptable', 'text' => 'Construisez l’arborescence des comptes selon votre entreprise et ajustez-la.'],
                ['title' => 'Écritures et grand livre', 'text' => 'Saisissez les écritures et obtenez aussitôt le grand livre et la balance.'],
                ['title' => 'États financiers', 'text' => 'Produisez des rapports comme le bilan et le compte de résultat à partir des écritures.'],
                ['title' => 'Clôture et rapprochement', 'text' => 'Verrouillez la période et contrôlez régulièrement les rapprochements de comptes.'],
            ],
        ],
        'automation' => [
            'slug' => 'automatisation',
            'headline' => 'Automatisation',
            'tagline' => 'Soumettez les tâches répétitives à des règles.',
            'summary' => 'Automatisez les tâches répétitives avec un moteur de règles, des workflows, des tâches planifiées et des webhooks.',
            'seo_title' => 'Module Automatisation : règles, workflows, webhooks',
            'body' => '<p>Le module Automatisation transforme les « si ceci se produit, fais cela » en règles. Sans écrire de code, vous déclenchez une notification, une tâche ou une mise à jour d’enregistrement dès que les conditions que vous avez définies sont réunies.</p><h2>Ce que vous pouvez faire</h2><ul><li>Créer des règles conditionnelles et des workflows en plusieurs étapes</li><li>Planifier des tâches à des heures et des jours précis</li><li>Transmettre des événements à d’autres systèmes par webhook</li></ul><p>Des modèles de règles permettent de démarrer rapidement avec les scénarios les plus courants.</p>',
            'features' => [
                ['title' => 'Moteur de règles', 'text' => 'Faites s’exécuter les opérations d’elles-mêmes grâce à des règles composées de conditions et d’actions.'],
                ['title' => 'Flux de travail', 'text' => 'Définissez des processus en plusieurs étapes, dans l’ordre et avec des points de validation.'],
                ['title' => 'Tâches planifiées', 'text' => 'Exécutez rapports, rappels et contrôles aux moments que vous choisissez.'],
                ['title' => 'Webhooks sortants', 'text' => 'Transmettez immédiatement les événements du système à des applications externes.'],
            ],
        ],
        'project' => [
            'slug' => 'gestion-de-projet',
            'headline' => 'Gestion de projet',
            'tagline' => 'Pilotez vos projets avec leurs tâches, leur temps et leurs fichiers.',
            'summary' => 'Projets, tâches, suivi du temps, fichiers de projet et vue de Gantt réunis dans un seul module.',
            'seo_title' => 'Module Projet : tâches, temps et diagramme de Gantt',
            'body' => '<p>Le module Projet découpe le travail lié à un client en tâches et garde au même endroit le temps, le responsable et les fichiers de chaque tâche. La vue de Gantt montre le déroulement du projet sur le calendrier.</p><h2>Ce que vous pouvez faire</h2><ul><li>Découper les projets en tâches et en responsables</li><li>Enregistrer le temps travaillé et le rattacher au projet</li><li>Conserver les fichiers du projet avec la tâche concernée</li></ul><p>Les projets sont liés aux fiches clients ; vous y accédez depuis la fiche client.</p>',
            'features' => [
                ['title' => 'Projets et tâches', 'text' => 'Découpez le projet en tâches et attribuez responsables et échéances.'],
                ['title' => 'Suivi du temps', 'text' => 'Imputez le temps travaillé à la tâche et suivez le coût du projet.'],
                ['title' => 'Fichiers de projet', 'text' => 'Conservez documents et plans dans le projet et la tâche concernés.'],
                ['title' => 'Vue de Gantt', 'text' => 'Suivez l’ordre et les dépendances des tâches sur le calendrier.'],
            ],
        ],
    ],
];
