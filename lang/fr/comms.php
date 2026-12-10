<?php

/*
| İletişim katmanı arayüz metinleri: kanal, durum, kategori, ciddiyet, kitle ve karar gerekçeleri; e-posta düzeni metinleri.
*/

return [

    'channels' => [
        'database' => 'Notification dans le panneau',
        'broadcast' => 'Notification en direct',
        'mail' => 'E-mail',
        'sms' => 'SMS',
    ],

    'statuses' => [
        'queued' => 'En file d’attente',
        'sending' => 'Envoi en cours',
        'sent' => 'Envoyé',
        'delivered' => 'Remis',
        'failed' => 'Échoué',
        'bounced' => 'Rejeté',
        'complained' => 'Plainte',
        'suppressed' => 'Bloqué',
        'cancelled' => 'Annulé',
    ],

    'event_types' => [
        'queued' => 'Mis en file d’attente',
        'sending' => 'Envoi démarré',
        'sent' => 'Envoyé',
        'deferred' => 'Différé',
        'delivered' => 'Remis',
        'failed' => 'Échoué',
        'bounced_soft' => 'Rebond temporaire',
        'bounced_hard' => 'Rebond définitif',
        'complained' => 'Plainte',
        'suppressed' => 'Bloqué',
        'retry_scheduled' => 'Nouvelle tentative planifiée',
        'webhook_received' => 'Notification du fournisseur reçue',
    ],

    'categories' => [
        'security' => 'Sécurité',
        'account' => 'Compte',
        'billing' => 'Facturation',
        'product' => 'Produit',
        'marketing' => 'Marketing',
        'operations' => 'Exploitation',
    ],

    /* SMS sürücü hataları (`SmsFailure`): kayda dil-nötr kod yazılır, panelde bu metinlerle okunur. */
    'sms_failures' => [
        'connection' => 'Erreur de connexion à :provider : :detail',
        'rejected' => ':provider a rejeté le message (code :code).',
        'temporary' => ':provider a signalé une erreur temporaire (code :code).',
        'missing_setting' => ':provider : :setting n’est pas défini.',
        'settings' => [
            'account_sid' => 'SID du compte',
            'password' => 'Mot de passe / Auth Token',
            'from' => 'Expéditeur (numéro ou SID du Messaging Service)',
            'usercode' => 'Code utilisateur',
            'header' => 'En-tête du message',
        ],
    ],

    'severities' => [
        'info' => 'Information',
        'notice' => 'Avis',
        'warning' => 'Avertissement',
        'critical' => 'Critique',
    ],

    'audiences' => [
        'staff' => 'Administrateurs',
        'customer' => 'Client',
        'contact' => 'Personne de contact',
        'user' => 'Utilisateur concerné',
    ],

    'suppression_reasons' => [
        'bounce_hard' => 'Rebond définitif',
        'bounce_soft' => 'Rebonds temporaires répétés',
        'complaint' => 'Plainte',
        'invalid' => 'Adresse invalide',
        'unsubscribe' => 'Désabonnement',
        'manual' => 'Ajout manuel',
    ],

    'mail' => [
        'greeting' => 'Bonjour :name,',
        'greeting_anonymous' => 'Bonjour,',
        'footer' => 'Ce message a été envoyé automatiquement à la suite d’une action liée à votre compte :brand.',
        'link_redacted' => 'Pour votre sécurité, le lien n’est pas conservé dans cet enregistrement ; utilisez le lien présent dans votre e-mail.',
        'unsubscribe' => 'Gérer les préférences e-mail ou se désabonner',
    ],

    /* Şablon yer tutucusu `{{ days:yol }}`: gün sayısı alıcı dilinde tekil/çoğul olarak yazılır (Almanca: "in 5 Tagen" kalıbı, yani yönelme hâli). */
    'units' => [
        'days' => '[0,1] :count jour|[2,*] :count jours',
    ],

];
