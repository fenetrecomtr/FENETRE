<?php

/*
| Lisans sunucusu: enum etiketleri, API hata iletileri ve imza anahtarı komut metinleri.
*/

return [
    'statuses' => [
        'active' => 'Active',
        'suspended' => 'Suspended',
        'revoked' => 'Revoked',
    ],
    'verdicts' => [
        'active' => 'Active',
        'invalid' => 'Invalid',
        'expired' => 'Expired',
        'domain_mismatch' => 'Domain mismatch',
        'suspended' => 'Suspended',
    ],
    'activation_statuses' => [
        'active' => 'Bound',
        'released' => 'Released',
    ],
    'grant_effects' => [
        'grant' => 'Grant',
        'deny' => 'Deny',
    ],
    'request_statuses' => [
        'open' => 'Open',
        'in_progress' => 'In progress',
        'granted' => 'Granted',
        'declined' => 'Declined',
        'cancelled' => 'Cancelled',
    ],
    'release_statuses' => [
        'processing' => 'Processing',
        'failed' => 'Failed',
        'draft' => 'Draft',
        'published' => 'Published',
        'withdrawn' => 'Withdrawn',
    ],
    'endpoints' => [
        'activate' => 'Activation',
        'check' => 'Check',
        'module/request' => 'Module request',
        'update/check' => 'Update check',
        'update/download' => 'Update download',
        'update/package' => 'Package download',
    ],
    'outcomes' => [
        'active' => 'Active',
        'invalid' => 'Invalid',
        'expired' => 'Expired',
        'suspended' => 'Suspended',
        'domain_mismatch' => 'Domain mismatch',
        'validation_failed' => 'Validation failed',
        'rate_limited' => 'Rate limited',
        'signing_unavailable' => 'Signing unavailable',
        'link_invalid' => 'Invalid link',
        'not_found' => 'Not found',
        'error' => 'Error',
    ],
    'key_statuses' => [
        'next' => 'Next',
        'active' => 'Active',
        'retired' => 'Retired',
    ],
    'reasons' => [
        'sharing_detected' => 'Automatically suspended because of suspected license sharing.',
    ],
    'errors' => [
        'malformed_json' => 'The request body is not a valid JSON object.',
        'payload_too_large' => 'The request body is too large.',
        'unsupported_media_type' => 'The content type must be JSON.',
        'validation_failed' => 'The request fields are invalid.',
        'rate_limited' => 'Too many requests. Please try again later.',
        'method_not_allowed' => 'This endpoint only accepts POST.',
        'signing_unavailable' => 'The signing service is currently unavailable.',
        'server_error' => 'An unexpected server error occurred.',
        'invalid_download_link' => 'The download link is invalid or has expired.',
        'not_found' => 'The requested resource was not found.',
    ],
    'keys' => [
        'generated' => 'Signing key generated: :kid (status: :status).',
        'fingerprint' => 'Fingerprint (SHA-256): :fingerprint',
        'healthy' => 'Signing keys are healthy.',
        'columns' => [
            'key' => 'Key',
            'issue' => 'Issue',
        ],
        'issues' => [
            'directory_unsafe' => 'The key directory is unsafe: it must be an absolute path outside the project directory.',
            'directory_missing' => 'The key directory does not exist.',
            'directory_permissions' => 'The key directory permissions are too open (owner only, 0700).',
            'no_active_key' => 'There is no active signing key.',
            'file_missing' => 'The private key file is missing or unreadable.',
            'file_permissions' => 'The private key file permissions are too open (owner read-only, 0400).',
            'file_unreadable' => 'The private key cannot be loaded (corrupt file or wrong passphrase).',
            'fingerprint_mismatch' => 'The private key does not match the stored public key.',
        ],
        'errors' => [
            'invalid_kid' => 'The key id may only contain lowercase letters, digits and hyphens (up to 32 characters).',
            'bits_too_small' => 'The RSA key length must be at least :bits bits.',
            'min_client_version_required' => '--min-client-version (X.Y.Z) is required with --next.',
            'active_exists' => 'An active key already exists; use --next for rotation.',
            'kid_taken' => 'This key id is already in use.',
            'file_exists' => 'A key file for this id already exists; it will not be overwritten.',
            'directory_not_configured' => 'The key directory is not configured (LICENSE_SIGNING_KEYS_DIRECTORY).',
            'directory_unsafe' => 'The key directory must be an absolute path outside the project directory (including storage and public).',
            'generation_failed' => 'The key pair could not be generated.',
            'write_failed' => 'The private key file could not be written.',
            'not_next' => 'Only a “next” key can be activated.',
            'licenses_remaining' => 'Still :count license(s) have not moved to this key.',
            'next_unusable' => 'The private file of the next key is missing, has unsafe permissions or does not match its public key; activating it would leave every license unsigned. Repair the key file first.',
            'cannot_retire_active' => 'An active key cannot be retired.',
            'licenses_pinned' => 'The key cannot be retired because licenses are bound to it.',
        ],
    ],
    'health' => [
        'healthy' => 'The license server is healthy.',
        'columns' => [
            'severity' => 'Level',
            'issue' => 'Issue',
        ],
        'severity' => [
            'error' => 'Error',
            'warning' => 'Warning',
        ],
        'issues' => [
            'app_url_not_https' => 'APP_URL does not start with https; download links are rejected by ERP clients.',
            'app_url_local' => 'APP_URL points to a local address; it must be the real domain in production.',
            'proxy_untrusted' => 'Requests carry proxy headers but TRUSTED_PROXIES is empty; rate limits treat every client as one address.',
            'clock_skew' => 'The server clock is off by :detail s from the external source; ERP clients may reject answers.',
            'clock_database_skew' => 'The application clock differs from the database clock by :detail s.',
            'clock_source_unreachable' => 'The external time source could not be reached.',
        ],
    ],
    'reencrypt' => [
        'checked' => 'Checked: :count license keys are decryptable and consistent (nothing was written).',
        'done' => 'Re-encrypted :count license keys.',
        'failed' => ':count records that could not be decrypted or whose digest did not match were left unchanged. Make sure the old APP_KEY is listed in APP_PREVIOUS_KEYS.',
    ],
];
