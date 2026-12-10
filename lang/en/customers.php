<?php

return [
    'model' => 'Customer',
    'plural' => 'Customers',
    'types' => [
        'individual' => 'Individual',
        'organization' => 'Organization',
    ],
    'statuses' => [
        'active' => 'Active',
        'passive' => 'Inactive',
    ],
    'steps' => [
        'identity' => 'Type and Identity',
        'contact' => 'Contact',
        'address' => 'Address and Notes',
    ],
    'fields' => [
        'type' => 'Type',
        'name' => 'Name / Display Name',
        'legal_name' => 'Legal Name',
        'tax_office' => 'Tax Office',
        'tax_number' => 'Tax Number',
        'email' => 'Email',
        'phone' => 'Phone',
        'website' => 'Website',
        'locale' => 'Preferred Language',
        'country' => 'Country',
        'city' => 'City',
        'address' => 'Address',
        'notes' => 'Notes',
        'status' => 'Status',
        'public_id' => 'ID',
        'installations' => 'Installations',
        'created_at' => 'Created',
    ],
    'contacts' => [
        'title' => 'Contacts',
        'name' => 'Full Name',
        'job_title' => 'Job Title',
        'is_primary' => 'Primary Contact',
        'receives_billing' => 'Receives Billing Emails',
        'singular' => 'Contact',
    ],
    'installations' => [
        'title' => 'Installations',
        'label' => 'Label',
        'domain' => 'Domain',
        'singular' => 'Installation',
    ],
];
