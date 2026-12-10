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

    /* SMS sürücü hataları (`SmsFailure`): kayda dil-nötr kod yazılır, panelde bu metinlerle okunur. */
    'sms_failures' => [
        'connection' => ':provider connection error: :detail',
        'rejected' => ':provider rejected the message (code :code).',
        'temporary' => ':provider reported a temporary error (code :code).',
        'missing_setting' => ':provider: :setting is not set.',
        'settings' => [
            'account_sid' => 'Account SID',
            'password' => 'Password / Auth Token',
            'from' => 'Sender (number or Messaging Service SID)',
            'usercode' => 'User code',
            'header' => 'Message header',
        ],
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

    'mail' => [
        'greeting' => 'Hello :name,',
        'greeting_anonymous' => 'Hello,',
        'footer' => 'This message was sent automatically because of an action related to your :brand account.',
        'link_redacted' => 'For your security, the link is not stored in this record; use the link in your email.',
        'unsubscribe' => 'Manage email preferences or unsubscribe',
    ],

    /* Şablon yer tutucusu `{{ days:yol }}`: gün sayısı alıcı dilinde tekil/çoğul olarak yazılır (Almanca: "in 5 Tagen" kalıbı, yani yönelme hâli). */
    'units' => [
        'days' => '{1} :count day|[2,*] :count days',
    ],

];
