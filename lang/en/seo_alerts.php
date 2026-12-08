<?php

return [
    'validation' => [
        'jsonld_context' => 'Structured data: @context may only be schema.org.',
        'contact_invalid' => 'The contact value must be a valid email address, phone number, or https URL, and cannot contain line breaks or spaces.',
    ],
    'security_expiry' => [
        'soon' => [
            'title' => 'security.txt Is About to Expire',
            'body' => 'The security.txt file expires on :date. Renew it on the SEO Settings page to keep it published.',
        ],
        'expired' => [
            'title' => 'security.txt Has Expired',
            'body' => 'The security.txt file expired on :date and is no longer published. Enter a new date on the SEO Settings page.',
        ],
    ],
    'command' => [
        'disabled' => 'security.txt is not enabled; nothing to check.',
        'ok' => 'The security.txt expiry date is far enough away.',
        'notified_soon' => 'security.txt is about to expire; :count administrators were notified.',
        'notified_expired' => 'security.txt has expired; :count administrators were notified.',
    ],
];
