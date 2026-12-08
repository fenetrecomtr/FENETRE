<?php

/*
| Tasarım sistemi gezinti bileşenleri metinleri (üst çubuk, menüler, alt bilgi, dil değiştirici, kurulum istemi, durum şeridi).
| Başlık ve düğme etiketleri tr ve en'de Başlık Büyük Harf kuralıyla yazılır; cümleler normal yazım kuralındadır.
*/

return [
    'mobile_navigation' => 'Menu mobile',
    'tab_navigation' => 'Menu du bas',
    'sidebar_navigation' => 'Menu latéral',
    'footer_navigation' => 'Menu du pied de page',
    'legal_navigation' => 'Liens légaux',
    'social_links' => 'Réseaux sociaux',
    'all' => 'Tout',
    'menu' => 'Menu',
    'current_section' => 'rubrique actuelle',
    'badge_unit' => 'nouvel élément|nouveaux éléments',
    'view_all' => 'Tout afficher',
    'language' => [
        'change' => 'Changer de langue',
        'change_labeled' => 'Changer de langue :',
        'unavailable' => 'Cette page n’existe pas dans cette langue ; le lien mène à l’accueil de cette langue.',
        'list' => 'Langues',
    ],
    'language_suggest' => [
        'message' => 'Cette page est aussi disponible en français.',
        'action' => 'Continuer en français',
    ],
    'install' => [
        'title' => 'Installer l’application',
        'description' => 'Ajoutez-la à votre écran d’accueil pour l’ouvrir rapidement, comme une application.',
        'action' => 'Installer',
        'dismiss' => 'Pas maintenant',
        'guide_title' => 'Ajouter à l’écran d’accueil',
        'ios_steps' => [
            'Appuyez sur le bouton Partager dans la barre d’outils de Safari.',
            'Choisissez « Sur l’écran d’accueil » dans la liste.',
            'Appuyez sur « Ajouter » en haut à droite.',
        ],
        'mac_steps' => [
            'Ouvrez le menu « Fichier » dans la barre des menus.',
            'Choisissez « Ajouter au Dock ».',
            'Confirmez avec « Ajouter ».',
        ],
    ],
    'status' => [
        'offline' => 'Vous êtes hors ligne. Les pages déjà ouvertes restent disponibles.',
        'online' => 'La connexion est rétablie.',
        'update' => 'Une nouvelle version est disponible.',
        'refresh' => 'Actualiser',
    ],
];
