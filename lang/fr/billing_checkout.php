<?php

/*
| Pages de commande et portail de facturation client (interface publique, sans compte).
| Titres, boutons et en-têtes de tableau en casse de titre ; phrases en casse normale.
*/

return [
    'fields' => [
        'plan' => 'Offre',
        'period' => 'Période de facturation',
        'currency' => 'Devise',
        'coupon' => 'Code Promo',
        'country' => 'Pays',
        'name' => 'Nom ou Société',
        'email' => 'E-mail',
        'tax_id' => 'Numéro Fiscal',
        'tax_office' => 'Centre des Impôts',
        'city' => 'Ville',
        'postal_code' => 'Code Postal',
        'address' => 'Adresse',
        'accept_terms' => 'Conditions',
    ],

    'errors' => [
        'rate_limited' => 'Trop de tentatives en peu de temps. Veuillez patienter un instant avant de réessayer.',
        'too_many_failures' => 'Plusieurs tentatives de paiement ont échoué à la suite. Par sécurité, veuillez réessayer plus tard.',
        'currency_unavailable' => 'Les paiements ne sont pas disponibles pour le moment dans la devise choisie.',
        'gateway_unavailable' => 'Le prestataire de paiement est actuellement injoignable. Votre commande est conservée ; veuillez réessayer dans quelques minutes.',
        'already_paid' => 'Cette commande a déjà été payée.',
        'order_not_payable' => 'Cette commande ne peut pas être payée.',
        'order_expired' => 'Cette commande a expiré. Veuillez passer une nouvelle commande.',
        'busy' => 'Votre commande est en cours de traitement. Veuillez patienter quelques secondes sans fermer la page.',
        'price_unavailable' => 'L’offre choisie n’est pas vendue dans cette devise et cette période de facturation.',
        'price_changed' => 'Le prix a été mis à jour. Veuillez vérifier le nouveau récapitulatif et confirmer de nouveau votre commande.',
        'tax_id_invalid' => 'Le numéro fiscal saisi n’est pas valide.',
        'verification_failed' => 'La vérification de sécurité n’a pas pu aboutir. Veuillez renvoyer le formulaire.',
        'plan_unavailable' => 'L’offre choisie ne peut pas être achetée.',
    ],

    'access' => [
        'conflict' => 'Cette adresse e-mail est déjà enregistrée. S’il s’agit de la vôtre, définissez votre mot de passe avec le lien envoyé puis connectez-vous.',
    ],

    'mail' => [
        'profile_changed_subject' => 'Vos informations de facturation ont été modifiées',
        'profile_changed_title' => 'Informations de facturation modifiées',
        'profile_changed_intro' => 'L’e-mail de facturation ou le numéro fiscal de votre compte de facturation :brand vient d’être modifié.',
        'profile_changed_notice' => 'Si vous êtes à l’origine de cette modification, vous pouvez ignorer cet e-mail. Dans le cas contraire, contactez-nous immédiatement afin que nous sécurisions votre compte.',
    ],

    'portal' => [
        'cancel' => 'Résilier l’Abonnement',
        'cancel_note' => 'Motif du départ (facultatif)',
        'print' => 'Imprimer / Enregistrer en PDF',
        'flash' => [
            'cancelled' => 'Votre abonnement sera résilié à la fin de la période en cours.',
            'resumed' => 'La résiliation a été annulée ; votre abonnement continuera de se renouveler.',
            'plan_scheduled' => 'Le changement d’offre prendra effet à la fin de la période en cours.',
            'method_submitted' => 'Les informations de votre moyen de paiement ont été transmises. Il apparaîtra dans la liste dès que le prestataire l’aura confirmé.',
            'profile_saved' => 'Vos informations de facturation ont été mises à jour.',
        ],
        'errors' => [
            'cannot_resume' => 'La résiliation ne peut pas être annulée pour cet abonnement.',
            'plan_unavailable' => 'Le passage à l’offre choisie n’est pas possible.',
        ],
    ],

];
