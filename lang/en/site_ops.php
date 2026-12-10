<?php

/*
| Genel site işletimi: zamanlanmış yayın, form bildirimi (e-posta + panel) ve bakım komutları.
*/

return [
    'commands' => [
        'published' => 'Published: :published; failed: :failed.',
        'pruned' => 'Deleted. Form submissions: :forms; 404 counter rows: :hits.',
        'pruned_cache' => 'Deleted. Page cache files: :files; expired cache rows: :rows.',
    ],
    'scheduled_failed' => [
        'title' => 'Scheduled Publish Failed',
        'body' => '“:title” could not be published on time: :reason',
    ],
    'mail' => [
        'subject' => '[:brand] New :form submission',
        'title' => 'New :form Submission',
        'field' => 'Field',
        'value' => 'Value',
        'reference' => 'Reference: :reference',
        'intro' => 'A new :form submission was received from your site.',
        'fields' => [
            'name' => 'Full Name',
            'email' => 'Email',
            'phone' => 'Phone',
            'company' => 'Company',
            'subject' => 'Subject',
            'received' => 'Received At',
            'language' => 'Language',
            'source' => 'Source Page',
        ],
        'sections' => [
            'details' => 'Submission Details',
            'message' => 'Message',
        ],
        'open' => 'View in Panel',
        'reply_hint' => 'When you reply to this email, your reply goes straight to the sender.',
        'notice' => 'This message was sent according to your site’s form notification settings.',
    ],
    'panel' => [
        'title' => 'New :form Submission',
        'body' => 'Reference: :reference',
    ],
    'audit_links' => [
        'clean' => 'No broken internal links.',
        'found' => ':count broken internal link found.|:count broken internal links found.',
        'content' => 'Content',
        'locale' => 'Language',
        'link' => 'Link',
        'notification_title' => 'Broken internal links found',
        'notification_body' => 'The weekly audit found broken internal links (:count); run the `site:audit-links` command for details.',
    ],
];
