<?php

/*
| Medya klasör haritası etiketleri, tohum görsellerinin alternatif metinleri ve `site:media-relayout` çıktısı.
| Klasör haritasının kendisi `App\Support\Media\MediaFolders` sınıfındadır.
*/

return [
    'folders' => [
        'genel' => 'Général',
        'marka' => 'Marque',
        'ikon' => 'Icônes',
        'kurumsal' => 'Entreprise',
        'hizmetler' => 'Services',
        'erp-crm' => 'ERP et CRM',
        'referanslar' => 'Références',
        'projeler' => 'Projets',
        'blog' => 'Blog',
        'belgeler' => 'Documents',
    ],

    'command' => [
        'nothing' => 'Aucun média à déplacer ; tous les enregistrements respectent déjà l’organisation des dossiers.',
        'collection' => 'Collection',
        'from' => 'Chemin actuel',
        'to' => 'Nouveau chemin',
        'meaningless' => ':count fichier porte un nom composé uniquement de chiffres ; importez-le à nouveau avec un nom significatif.|:count fichiers portent un nom composé uniquement de chiffres ; importez-les à nouveau avec un nom significatif.',
        'dry_run' => ':count enregistrement sera déplacé. Exécutez la commande avec --apply pour appliquer le plan.|:count enregistrements seront déplacés. Exécutez la commande avec --apply pour appliquer le plan.',
        'applied' => ':count enregistrement a été déplacé.|:count enregistrements ont été déplacés.',
    ],

    'alt' => [
        'logo' => 'Symbole de logo provisoire affiché tant que le logo de la marque n’est pas importé',
        'share' => 'Image de partage par défaut avec un symbole de logo et des lignes de texte provisoires',
        'app_icon' => 'Source de l’icône de l’application avec un symbole de logo sur fond uni',
        'company' => 'Illustration schématique de cartes de membres de l’équipe et de chiffres clés de l’entreprise',
        'setup' => 'Illustration schématique d’unités de serveur et d’un contrôle d’installation terminé',
        'migration' => 'Illustration schématique d’un tableur transféré vers une liste d’enregistrements du système',
        'training' => 'Illustration schématique d’un tableau de formation avec des étapes et des participants',
        'support' => 'Illustration schématique d’une conversation de support et d’une fiche de ticket',
        'reference_retail' => 'Illustration schématique d’une fiche de référence client d’un commerce avec une citation et trois chiffres clés',
        'reference_manufacturing' => 'Illustration schématique d’une fiche de référence client d’un fabricant avec une citation et trois chiffres clés',
        'reference_services' => 'Illustration schématique d’une fiche de référence client d’une entreprise de services avec une citation et trois chiffres clés',
        'project_rollout' => 'Illustration schématique d’un calendrier de projet composé de barres par phase',
        'project_data_migration' => 'Illustration schématique d’un anneau de progression et des étapes de migration',
        'project_integration' => 'Illustration schématique d’un système central relié à six autres systèmes',
    ],
];
