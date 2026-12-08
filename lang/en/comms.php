<?php

/*
| İletişim katmanı arayüz metinleri: kanal, durum, kategori, ciddiyet, kitle ve karar gerekçeleri; e-posta düzeni metinleri.
*/

return [

    'channels' => [
        'database' => 'In-App Notification',
        'broadcast' => 'Live Notification',
        'mail' => 'Email',
        'sms' => 'SMS',
    ],

    'statuses' => [
        'queued' => 'Queued',
        'sending' => 'Sending',
        'sent' => 'Sent',
        'delivered' => 'Delivered',
        'failed' => 'Failed',
        'bounced' => 'Bounced',
        'complained' => 'Complained',
        'suppressed' => 'Suppressed',
        'cancelled' => 'Cancelled',
    ],

    'event_types' => [
        'queued' => 'Queued',
        'sending' => 'Sending Started',
        'sent' => 'Sent',
        'deferred' => 'Deferred',
        'delivered' => 'Delivered',
        'failed' => 'Failed',
        'bounced_soft' => 'Soft Bounce',
        'bounced_hard' => 'Hard Bounce',
        'complained' => 'Complaint',
        'suppressed' => 'Suppressed',
        'retry_scheduled' => 'Retry Scheduled',
        'webhook_received' => 'Provider Notification Received',
    ],

    'categories' => [
        'security' => 'Security',
        'account' => 'Account',
        'billing' => 'Billing',
        'product' => 'Product',
        'marketing' => 'Marketing',
        'operations' => 'Operations',
    ],

    'severities' => [
        'info' => 'Info',
        'notice' => 'Notice',
        'warning' => 'Warning',
        'critical' => 'Critical',
    ],

    'audiences' => [
        'staff' => 'Administrators',
        'customer' => 'Customer',
        'contact' => 'Contact Person',
        'user' => 'Affected User',
    ],

    'suppression_reasons' => [
        'bounce_hard' => 'Hard Bounce',
        'bounce_soft' => 'Repeated Soft Bounce',
        'complaint' => 'Complaint',
        'invalid' => 'Invalid Address',
        'unsubscribe' => 'Unsubscribed',
        'manual' => 'Added Manually',
    ],

    'decision_reasons' => [
        'allowed' => 'Allowed',
        'forced_critical' => 'Critical event: preferences overridden',
        'rule_disabled' => 'Disabled in the notification rules',
        'user_disabled' => 'Disabled in the user preferences',
        'permission_missing' => 'The recipient lacks permission for this event',
        'no_address' => 'The recipient has no address for this channel',
        'suppressed' => 'The address is on the suppression list',
        'unsubscribed' => 'The recipient unsubscribed from this category',
        'digested' => 'Included in the daily digest',
        'opt_in_missing' => 'The recipient has not opted in',
        'inactive_recipient' => 'The recipient is inactive',
        'template_inactive' => 'The template is inactive',
        'channel_unsupported' => 'The channel is not available for this recipient',
    ],

    'mail' => [
        'greeting' => 'Hello :name,',
        'greeting_anonymous' => 'Hello,',
        'footer' => 'This message was sent automatically because of an action related to your :brand account.',
        'link_redacted' => 'For your security, the link is not stored in this record; use the link in your email.',
        'unsubscribe' => 'Manage email preferences or unsubscribe',
    ],

];
