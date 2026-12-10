<?php

/*
| Konsol komutlarının (kurtarma, rol, saklama süresi ve panel adresi) çıktı metinleri.
*/

return [
    'account_missing' => 'No account is registered with this email address.',
    'owner_granted' => 'The account is now an active Owner; MFA setup will be required at the first sign-in.',
    'mfa_reset' => 'MFA has been reset; the account must set it up again at the next sign-in.',
    'roles_owner_exists' => 'An Owner already exists; nothing was changed.',
    'roles_no_active' => 'There is no active user, so no Owner could be assigned. Create the administrator account with `db:seed --class=AdminUserSeeder`.',
    'roles_migrated' => 'Roles were assigned to :count account.|Roles were assigned to :count accounts.',
    'activity_pruned' => ':count activity record was deleted.|:count activity records were deleted.',
    'activity_retention_too_short' => 'The retention period is too short (at least :default days, and at least :security days for security logs); no records were deleted.',
    'login_attempts_pruned' => ':count sign-in attempt record was deleted.|:count sign-in attempt records were deleted.',
    'login_attempts_retention_too_short' => 'The retention period is too short (at least :days days); no records were deleted.',
    'panel_reset_unsaved' => 'The database setting could not be written; only the mirror was reset. Run the command again once the database is back.',
    'panel_changed' => 'If you use the route cache, run `php artisan route:cache`; update the Nginx sign-in rate limit line for the new address.',
    'panel_address' => 'Panel address: :url',
    'panel_login' => 'Sign-in page: :url',
    'panel_out_of_sync' => 'The database setting differs or cannot be read (:stored). Synchronize it with `panel:path --sync`.',

    'design' => [
        'adoption_directory' => ':directory (:files views)',
        'adoption_row' => 'components :components · raw tags :raw · inline styles :styles',
        'adoption_total' => 'Total of raw tags and inline styles: :count (target 0; the rest are in the test exception table).',
        'tokens_extension' => 'The file name must end with .tokens.json.',
        'tokens_written' => 'Tokens written: :path',
    ],
    'lang_add' => [
        'invalid_code' => 'The language code must be 2-3 lowercase letters (e.g. es).',
        'exists' => 'Language :code already exists.',
        'invalid_name' => 'The language name cannot be empty or contain quotes or backslashes.',
        'invalid_region' => 'The region code must be 2 uppercase letters (e.g. ES).',
        'created' => 'Created the lang/:code skeleton.',
        'config_malformed' => 'config/locales.php is not in the expected format; the language was not registered.',
        'config_manual' => 'Add it by hand to the “supported” list in config/locales.php: :entry',
        'registered' => 'Added :entry (:region) to config/locales.php.',
        'config_hint' => 'Add this to the “supported” list in config/locales.php: :entry',
        'fill_hint' => 'Use System > Translation Manager to fill in the values.',
    ],
    'lang_check' => [
        'consistent' => 'The language files are consistent.',
        'issues_found' => ':count issue found.|:count issues found.',
        'columns' => ['Type', 'Language', 'File', 'Key', 'Detail'],
    ],
    'permissions' => [
        'consistent' => 'The permission catalog is consistent.',
        'no_policy' => 'Resource without a policy: :resource',
        'ungated_page' => 'Page without a permission gate: :class',
        'ungated_widget' => 'Widget without a permission gate: :class',
        'malformed' => 'Malformed permission: :value',
        'duplicate' => 'A permission value is duplicated.',
        'not_owner' => 'Permission missing from the Owner role: :value',
        'dead' => 'Dead permission (not enforced anywhere): :value',
    ],
];
