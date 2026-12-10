<?php

return [
    'model' => 'Klant',
    'plural' => 'Klanten',
    'types' => [
        'individual' => 'Particulier',
        'organization' => 'Organisatie',
    ],
    'statuses' => [
        'active' => 'Actief',
        'passive' => 'Inactief',
    ],
    'steps' => [
        'identity' => 'Type en identiteit',
        'contact' => 'Contact',
        'address' => 'Adres en notities',
    ],
    'fields' => [
        'type' => 'Type',
        'name' => 'Naam / Weergavenaam',
        'legal_name' => 'Statutaire naam',
        'tax_office' => 'Belastingkantoor',
        'tax_number' => 'Belastingnummer',
        'email' => 'E-mail',
        'phone' => 'Telefoon',
        'website' => 'Website',
        'locale' => 'Voorkeurstaal',
        'country' => 'Land',
        'city' => 'Plaats',
        'address' => 'Adres',
        'notes' => 'Notities',
        'status' => 'Status',
        'public_id' => 'Identificatie',
        'installations' => 'Installaties',
        'created_at' => 'Aangemaakt',
    ],
    'contacts' => [
        'title' => 'Contactpersonen',
        'name' => 'Volledige naam',
        'job_title' => 'Functie',
        'is_primary' => 'Primaire contactpersoon',
        'receives_billing' => 'Ontvangt factuurmails',
        'singular' => 'Contactpersoon',
    ],
    'installations' => [
        'title' => 'Installaties',
        'label' => 'Label',
        'domain' => 'Domein',
        'singular' => 'Installatie',
    ],
];
