<?php

/*
| Destek: gelen e-posta hattı ve ERP ucu metinleri.
*/

return [
    'empty_body' => '(The message body is empty)',
    'no_subject' => '(No subject)',
    'erp_errors' => [
        'https_required' => 'This endpoint is only available over HTTPS.',
        'malformed_json' => 'The request body must be a valid JSON object.',
        'payload_too_large' => 'The request body exceeds the allowed size.',
        'unsupported_media_type' => 'The request must be sent as JSON (Content-Type: application/json).',
        'validation_failed' => 'Some fields in the request are invalid.',
        'license_not_entitled' => 'This license is not entitled to support access.',
        'request_rejected' => 'The request could not be accepted.',
        'unavailable' => 'The support desk is temporarily unavailable. Please try again later.',
        'ticket_not_found' => 'Ticket not found.',
        'rate_limited' => 'Too many requests. Please try again later.',
    ],
    'notes' => [
        'unverified_sender' => 'This message looked like a reply to ticket :ticket_no, but the sender could not be verified as that ticket’s requester or follower. It was opened as a new ticket; merge it manually if needed.',
        'attachments_rejected' => 'Some attachments failed the security check and were not saved:',
        'attachment_line' => '- :name (:reason)',
        'erp_diagnostics' => 'ERP diagnostics:',
    ],
    'attachment_reasons' => [
        'too_many' => 'attachment count limit exceeded',
        'total_too_large' => 'total attachment size limit exceeded',
        'empty' => 'file is empty',
        'too_large' => 'file is too large',
        'blocked_extension' => 'executable or unsafe file type',
        'extension_not_allowed' => 'file type is not allowed',
        'mime_mismatch' => 'file content does not match its extension',
        'suspicious_content' => 'suspicious content',
        'storage_failed' => 'file could not be saved',
    ],
    'commands' => [
        'imap_disabled' => 'IMAP polling is disabled.',
        'polled' => ':count message processed.|:count messages processed.',
        'queued' => ':count mailbox queued for polling.|:count mailboxes queued for polling.',
    ],
    'alerts' => [
        'mailbox_disabled' => [
            'title' => 'Mailbox Disabled',
            'body' => 'The mailbox :mailbox was disabled after repeated errors; incoming mail is no longer being read. Last error: :error',
        ],
        'mailbox_reset' => [
            'title' => 'Mailbox Checkpoint Reset',
            'body' => 'The UIDVALIDITY of the folder in :mailbox changed; the mailbox is being read from the start, and messages already processed are skipped as duplicates.',
        ],
        'inbound_flood' => [
            'title' => 'Inbound Email Flood Limit Exceeded',
            'body' => 'Messages from :sender to :mailbox are being ignored because of the flood limit. The address may be spoofed.',
        ],
    ],
];
