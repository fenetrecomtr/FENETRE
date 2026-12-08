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
        'suppressed' => 'Supprimé',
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
        'suppressed' => 'Supprimé',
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

    'decision_reasons' => [
        'allowed' => 'Autorisé',
        'forced_critical' => 'Événement critique : préférences ignorées',
        'rule_disabled' => 'Désactivé dans les règles de notification',
        'user_disabled' => 'Désactivé dans les préférences de l’utilisateur',
        'permission_missing' => 'Le destinataire n’a pas l’autorisation pour cet événement',
        'no_address' => 'Le destinataire n’a pas d’adresse pour ce canal',
        'suppressed' => 'L’adresse figure sur la liste de suppression',
        'unsubscribed' => 'Le destinataire s’est désabonné de cette catégorie',
        'digested' => 'Inclus dans le récapitulatif quotidien',
        'opt_in_missing' => 'Le consentement du destinataire est manquant',
        'inactive_recipient' => 'Le destinataire est inactif',
        'template_inactive' => 'Le modèle est désactivé',
        'channel_unsupported' => 'Le canal n’est pas disponible pour ce destinataire',
    ],

    'mail' => [
        'greeting' => 'Bonjour :name,',
        'greeting_anonymous' => 'Bonjour,',
        'footer' => 'Ce message a été envoyé automatiquement à la suite d’une action liée à votre compte :brand.',
        'link_redacted' => 'Pour votre sécurité, le lien n’est pas conservé dans cet enregistrement ; utilisez le lien présent dans votre e-mail.',
        'unsubscribe' => 'Gérer les préférences e-mail ou se désabonner',
    ],

];
