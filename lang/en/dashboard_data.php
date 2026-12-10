<?php

/*
| Dashboard data layer strings: security advisor alerts, preference validation messages and command output.
| UI titles use title case; sentences follow regular American English.
*/

return [

    'security' => [
        'checks' => [
            'security_txt' => [
                'title' => 'security.txt Expiry',
                'disabled' => 'security.txt is not published; security researchers cannot reach you.',
                'missing_expires' => 'The security.txt file has no required “Expires” field.',
                'expired' => 'security.txt expired on :date and is no longer being served.',
                'expiring' => 'security.txt expires in :days day (:date). Extend its validity.|security.txt expires in :days days (:date). Extend its validity.',
            ],
            'signing_key' => [
                'title' => 'License Signing Key',
                'no_active_key' => 'There are active licenses but no active signing key.',
                'rotation_due' => 'The active signing key has been in use for :days day and no next key is ready. Plan a key rotation.|The active signing key has been in use for :days days and no next key is ready. Plan a key rotation.',
            ],
            'admin_mfa' => [
                'title' => 'Administrator Multi-Factor Authentication',
                'uncovered' => ':count administrator account has no multi-factor authentication set up.|:count administrator accounts have no multi-factor authentication set up.',
            ],
            'failed_logins' => [
                'title' => 'Failed Sign-In Attempts',
                'spike' => ':count incorrect password attempt was made in the last hour.|:count incorrect password attempts were made in the last hour.',
            ],
            'locked_accounts' => [
                'title' => 'Locked Accounts',
                'locked' => ':count administrator account is currently locked.|:count administrator accounts are currently locked.',
            ],
            'unsigned_release' => [
                'title' => 'Unsigned Releases',
                'unsigned' => ':count published release is missing a checksum or signature; clients cannot verify the package.|:count published releases are missing a checksum or signature; clients cannot verify the package.',
            ],
            'failed_jobs' => [
                'title' => 'Failed Background Jobs',
                'failed' => ':count background job failed in the last 24 hours.|:count background jobs failed in the last 24 hours.',
            ],
            'realtime' => [
                'title' => 'Real-Time Connection',
                'unreachable' => 'The real-time server (port :port) is unreachable; panels update by polling.',
            ],
            'search' => [
                'title' => 'Search Engine',
                'unreachable' => 'The advanced search engine is unreachable; search is temporarily using the database engine.',
            ],
            'debug_mode' => [
                'title' => 'Debug Mode',
                'enabled' => 'Debug mode is enabled in production; detailed error pages can leak internal information.',
            ],
        ],
    ],

    'preferences' => [
        'version_conflict' => 'The layout was changed in another tab. Refresh the page and try again.',
        'unknown_widget' => 'Invalid widget selection.',
        'not_hideable' => 'This widget cannot be hidden.',
        'invalid_span' => 'Invalid widget width.',
    ],

    'commands' => [
        'snapshot_done' => 'Daily metric history written (:count new row).|Daily metric history written (:count new rows).',
        'warm_done' => 'Dashboard cache warmed.',
        'prune_done' => 'Cleaned up: :dismissals snooze records, :recent recent-item rows.',
    ],

];
