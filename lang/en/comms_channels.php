<?php

/*
| Dış kanal altyapısı metinleri: e-posta DNS sağlık denetimi ve kanal komutlarının çıktıları.
*/

return [
    'dns' => [
        'no_domain' => 'The sender domain could not be determined; set the sender email address or the DNS domain setting.',
        'spf_missing' => 'No SPF record found. Add a “v=spf1” TXT record that authorizes your sending servers.',
        'spf_multiple' => 'More than one SPF record exists. Receivers treat this as an error; merge them into a single record.',
        'spf_permissive' => 'The SPF record allows any sender. End the record with “~all” or “-all”.',
        'spf_ok' => 'The SPF record is valid.',
        'dkim_no_selector' => 'No DKIM selector is configured; add the selector to check in the settings.',
        'dkim_missing' => 'No valid DKIM public key was found for the “:selector” selector.',
        'dkim_ok' => 'The DKIM public key for the “:selector” selector is valid.',
        'dmarc_missing' => 'No DMARC record found. Add a “v=DMARC1” TXT record at the “_dmarc” name.',
        'dmarc_monitoring_only' => 'The DMARC policy is monitoring-only (“p=none”). Switch to “quarantine” or “reject” when ready.',
        'dmarc_ok' => 'The DMARC record is valid and an enforcement policy is active.',
    ],
    'commands' => [
        'inbound_not_configured' => 'The bounce mailbox is not configured; polling skipped.',
        'inbound_done' => ':read messages read: :processed processed, :ignored ignored, :duplicate duplicates.',
        'prune_done' => 'Message log pruned: :bodies_purged bodies cleared, :messages_deleted records deleted, :inbound_deleted inbound events deleted.',
        'digest_more' => '... and :count more notification|... and :count more notifications',
        'digests_done' => 'Daily digest run finished: :count digest sent.|Daily digest run finished: :count digests sent.',
        'sms_reports_done' => 'SMS reports processed: :processed updated, :ignored ignored, :duplicate duplicates.',
        'dns_check' => 'Check',
        'dns_status' => 'Status',
        'dns_host' => 'DNS Name',
        'dns_message' => 'Details',
    ],
];
