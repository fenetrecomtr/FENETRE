<?php

/*
| Tasarım sistemi gezinti bileşenleri metinleri (üst çubuk, menüler, alt bilgi, dil değiştirici, kurulum istemi, durum şeridi).
| Başlık ve düğme etiketleri tr ve en'de Başlık Büyük Harf kuralıyla yazılır; cümleler normal yazım kuralındadır.
*/

return [
    'mobile_navigation' => 'Mobile Menu',
    'tab_navigation' => 'Bottom Menu',
    'sidebar_navigation' => 'Side Menu',
    'footer_navigation' => 'Footer Menu',
    'legal_navigation' => 'Legal Links',
    'social_links' => 'Social Media',
    'all' => 'All',
    'menu' => 'Menu',
    'current_section' => 'current section',
    'badge_unit' => 'new item|new items',
    'view_all' => 'View All',
    'language' => [
        'change' => 'Change Language',
        'change_labeled' => 'Change Language:',
        'unavailable' => 'This page is not available in this language; the link goes to the home page of that language.',
        'list' => 'Languages',
    ],
    'language_suggest' => [
        'message' => 'This page is also available in English.',
        'action' => 'Continue in English',
    ],
    'install' => [
        'title' => 'Install the App',
        'description' => 'Add it to your home screen so it opens fast, like an app.',
        'action' => 'Install',
        'dismiss' => 'Not Now',
        'guide_title' => 'Add to Home Screen',
        'ios_steps' => [
            'Tap the Share button in the Safari toolbar.',
            'Choose “Add to Home Screen” from the list.',
            'Tap “Add” in the top-right corner.',
        ],
        'mac_steps' => [
            'Open the File menu in the menu bar.',
            'Choose “Add to Dock.”',
            'Confirm with “Add.”',
        ],
    ],
    'status' => [
        'offline' => 'You are offline. Pages you opened before are still available.',
        'online' => 'You are back online.',
        'update' => 'A new version is ready.',
        'refresh' => 'Refresh',
    ],
];
