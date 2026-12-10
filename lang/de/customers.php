<?php

return [
    'model' => 'Kunde',
    'plural' => 'Kunden',
    'types' => [
        'individual' => 'Privatperson',
        'organization' => 'Organisation',
    ],
    'statuses' => [
        'active' => 'Aktiv',
        'passive' => 'Inaktiv',
    ],
    'steps' => [
        'identity' => 'Art und Identität',
        'contact' => 'Kontakt',
        'address' => 'Adresse und Notizen',
    ],
    'fields' => [
        'type' => 'Art',
        'name' => 'Name / Anzeigename',
        'legal_name' => 'Offizielle Firmenbezeichnung',
        'tax_office' => 'Finanzamt',
        'tax_number' => 'Steuernummer',
        'email' => 'E-Mail',
        'phone' => 'Telefon',
        'website' => 'Website',
        'locale' => 'Bevorzugte Sprache',
        'country' => 'Land',
        'city' => 'Stadt',
        'address' => 'Adresse',
        'notes' => 'Notizen',
        'status' => 'Status',
        'public_id' => 'Kennung',
        'installations' => 'Installationen',
        'created_at' => 'Erstellt',
    ],
    'contacts' => [
        'title' => 'Ansprechpartner',
        'name' => 'Vor- und Nachname',
        'job_title' => 'Position',
        'is_primary' => 'Hauptansprechpartner',
        'receives_billing' => 'Erhält Rechnungs-E-Mails',
        'singular' => 'Ansprechpartner',
    ],
    'installations' => [
        'title' => 'Installationen',
        'label' => 'Bezeichnung',
        'domain' => 'Domain',
        'singular' => 'Installation',
    ],
];
