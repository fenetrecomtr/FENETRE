<?php

/*
| Genel site formları (iletişim ve demo talebi): form başlıkları, düğmeler, teşekkür metinleri, bildirimler, rıza satırı ve
| iletişim bilgileri kartı etiketleri. Alan etiketleri ve doğrulama iletileri `site_ui.forms` altındadır.
| Panelde yazılan blok metinleri (başlık, giriş, teşekkür) veritabanındadır; buradakiler yalnız varsayılanlardır.
*/

return [
    'forms' => [
        'contact' => [
            'title' => 'Formulaire de contact',
            'submit' => 'Envoyer le message',
            'thanks_title' => 'Message reçu',
            'thanks_text' => 'Votre message nous est bien parvenu. Nous vous répondrons dans les meilleurs délais.',
        ],
        'demo_request' => [
            'title' => 'Demande de démonstration',
            'submit' => 'Demander une démonstration',
            'thanks_title' => 'Demande de démonstration reçue',
            'thanks_text' => 'Nous avons bien reçu votre demande. Notre équipe vous contactera pour convenir de la démonstration.',
        ],
    ],
    'notices' => [
        'invalid' => 'Le formulaire contient des champs manquants ou incorrects. Veuillez corriger les champs signalés et renvoyer le formulaire.',
        'resubmit' => 'La vérification de sécurité n’a pas pu être effectuée. Vos informations ont été conservées ; veuillez renvoyer le formulaire.',
    ],
    'consent' => [
        'label' => 'J’accepte que mes données personnelles soient traitées conformément à la :policy.',
        'policy' => 'politique de confidentialité',
        'plain' => 'J’accepte que mes données personnelles soient traitées.',
    ],
    'trap' => 'Laissez ce champ vide',
    'captcha' => [
        'noscript' => 'La vérification anti-robot nécessite JavaScript. Activez JavaScript pour envoyer le formulaire.',
    ],
    'contact' => [
        'title' => 'Coordonnées',
        'description' => 'Contactez-nous par téléphone, WhatsApp ou e-mail, ou rendez-nous visite à notre adresse.',
        'phone' => 'Téléphone',
        'whatsapp' => 'WhatsApp',
        'email' => 'E-mail',
        'live_support' => 'Assistance en direct',
        'live_support_action' => 'Démarrer le chat',
        'address' => 'Adresse',
        'directions' => 'Itinéraire',
        'hours' => 'Horaires d’ouverture',
        'closed' => 'Fermé',
    ],
    'thanks' => [
        'home' => 'Retour à l’accueil',
    ],
];
