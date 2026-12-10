<?php

return [
    'model' => 'Client',
    'plural' => 'Clients',
    'types' => [
        'individual' => 'Particulier',
        'organization' => 'Organisation',
    ],
    'statuses' => [
        'active' => 'Actif',
        'passive' => 'Inactif',
    ],
    'steps' => [
        'identity' => 'Type et identité',
        'contact' => 'Contact',
        'address' => 'Adresse et notes',
    ],
    'fields' => [
        'type' => 'Type',
        'name' => 'Nom / Nom affiché',
        'legal_name' => 'Raison sociale',
        'tax_office' => 'Centre des impôts',
        'tax_number' => 'Numéro fiscal',
        'email' => 'E-mail',
        'phone' => 'Téléphone',
        'website' => 'Site web',
        'locale' => 'Langue préférée',
        'country' => 'Pays',
        'city' => 'Ville',
        'address' => 'Adresse',
        'notes' => 'Notes',
        'status' => 'Statut',
        'public_id' => 'Identifiant',
        'installations' => 'Installations',
        'created_at' => 'Créé le',
    ],
    'contacts' => [
        'title' => 'Contacts',
        'name' => 'Nom complet',
        'job_title' => 'Fonction',
        'is_primary' => 'Contact principal',
        'receives_billing' => 'Reçoit la facturation',
        'singular' => 'Contact',
    ],
    'installations' => [
        'title' => 'Installations',
        'label' => 'Libellé',
        'domain' => 'Domaine',
        'singular' => 'Installation',
    ],
];
