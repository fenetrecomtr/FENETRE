<?php

return [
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
        'notified_soon' => '{0} security.txt is about to expire; no administrators were notified.|{1} security.txt is about to expire; :count administrator was notified.|[2,*] security.txt is about to expire; :count administrators were notified.',
        'notified_expired' => '{0} security.txt has expired; no administrators were notified.|{1} security.txt has expired; :count administrator was notified.|[2,*] security.txt has expired; :count administrators were notified.',
    ],
];
