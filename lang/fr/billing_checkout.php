<?php

/*
| Pages de commande et portail de facturation client (interface publique, sans compte).
| Libellés, titres, boutons et en-têtes de tableau en casse de phrase (majuscule initiale seulement) ; phrases en casse normale.
*/

return [
    'fields' => [
        'plan' => 'Offre',
        'period' => 'Période de facturation',
        'currency' => 'Devise',
        'coupon' => 'Code promo',
        'country' => 'Pays',
        'name' => 'Nom ou société',
        'email' => 'E-mail',
        'tax_id' => 'Numéro fiscal',
        'tax_office' => 'Centre des impôts',
        'city' => 'Ville',
        'postal_code' => 'Code postal',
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

];
