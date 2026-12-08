<?php

/*
| İletişim ve API güvenlik metinleri: ayar doğrulamaları, tercih sayfası, test gönderimi, özetler ve sürücü uyarıları.
*/

return [

    'destination_denied' => 'Changing the server, port, username or encryption requires the secret management permission; those fields were not saved.',
    'private_host' => 'The server name cannot point to an internal network (local name or private IP range).',
    'preferences' => [
        'title' => 'Email Preferences',
        'intro' => 'Manage the optional messages :brand sends you.',
        'saved' => 'Your preferences have been saved.',
        'save' => 'Save',
        'mandatory' => 'Security, account and billing messages are required to operate the service and cannot be turned off.',
        'descriptions' => [
            'product' => 'New releases and product announcements.',
            'marketing' => 'Promotions and marketing messages (only if you opt in).',
        ],
    ],
    'test_sms' => [
        'not_allowed' => 'Test SMS messages can only be sent to the test numbers allowed in the configuration (COMMS_SMS_TEST_NUMBERS).',
    ],

];
