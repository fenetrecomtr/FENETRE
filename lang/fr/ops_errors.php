<?php

/*
| Textes des pages d’erreur (403, 404, 410, 419, 429, 500, 503 et les textes de repli génériques 4xx/5xx). Les titres suivent la
| casse de titre ; les messages sont des phrases normales. Aucun texte ne contient de marque, de nom de domaine ni de détail technique.
*/

return [
    'reference' => 'Référence',
    '403' => ['title' => 'Accès Refusé', 'message' => 'Vous n’avez pas l’autorisation de consulter cette page.'],
    '404' => ['title' => 'Page Introuvable', 'message' => 'La page recherchée est introuvable ou a peut-être été supprimée.'],
    '410' => ['title' => 'Contenu Supprimé', 'message' => 'Le contenu recherché a été supprimé définitivement et n’est plus disponible.'],
    '419' => ['title' => 'Session Expirée', 'message' => 'Votre session a expiré car la page est restée ouverte trop longtemps. Actualisez la page et réessayez.'],
    '429' => ['title' => 'Trop De Requêtes', 'message' => 'Vous avez envoyé trop de requêtes en peu de temps. Patientez un instant puis réessayez.'],
    '500' => ['title' => 'Une Erreur Est Survenue', 'message' => 'Une erreur inattendue s’est produite lors du traitement de votre demande. Si le problème persiste, communiquez la référence ci-dessous au support.'],
    '503' => ['title' => 'Maintenance Temporaire', 'message' => 'Le service est actuellement indisponible. Veuillez réessayer dans quelques instants.'],
    '4xx' => ['title' => 'Demande Non Aboutie', 'message' => 'Votre demande n’a pas pu être traitée. Vérifiez les informations et réessayez.'],
    '5xx' => ['title' => 'Erreur Du Serveur', 'message' => 'Le serveur ne peut pas traiter votre demande pour le moment. Veuillez réessayer dans un instant.'],
];
