<?php

/*
| Operator setup guide: the admin panel page, the `php artisan ops:guide` output and the blueprints copy share these texts.
| No secret values appear here; only key names, commands and steps.
*/

return [
    'navigation' => 'Setup Guide',
    'title' => 'Operator Setup Guide',
    'description' => 'Environment keys, provider URLs, verification commands, process management, backups, key management and the final checklist for a production install.',
    'page' => [
        'command_hint' => 'The same content in the terminal: :command',
    ],
    'command' => [
        'invalid_locale' => 'Unsupported locale: :locale',
        'invalid_format' => 'Unsupported format: :format (use markdown or text)',
        'written' => 'Guide written: :path',
        'unwritable' => 'The guide file could not be written: :path',
    ],

    'sections' => [
        'requirements' => ['title' => 'Requirements', 'intro' => 'What must be ready on the server before you start.'],
        'environment' => ['title' => 'Environment Keys', 'intro' => 'Keys to fill in the .env file on the server. Values stay on the server only; this guide contains none.'],
        'webhooks' => ['title' => 'Provider URLs', 'intro' => 'Callback URLs to register in the payment, email and SMS providers’ own dashboards.'],
        'verification' => ['title' => 'Verification Commands', 'intro' => 'Run them in order after entering the keys; none of them prints a value.'],
        'processes' => ['title' => 'Processes, Scheduler and Web Server', 'intro' => 'Queue workers, the scheduler and the realtime channel run under Supervisor; the templates live in the deploy directory of the repository.'],
        'backups' => ['title' => 'Backups', 'intro' => 'The nightly backup is taken by the scheduler; restore verification runs weekly.'],
        'keys' => ['title' => 'Key Management', 'intro' => 'Creating, storing and rotating the application key, the license signing keys and the backup encryption key.'],
        'security' => ['title' => 'Security Headers and Discovery Files', 'intro' => 'Decisions on the content security policy, security.txt, ads.txt and the Android verification file.'],
        'checklist' => ['title' => 'Pre-Launch Checklist', 'intro' => 'Do not open the site to the public until every item is done.'],
    ],

    'requirements' => [
        'extensions' => 'Required PHP extensions: :list.',
        'steps' => [
            'PHP 8.5, MySQL 8.4 (8.0.16 at minimum), Nginx with PHP-FPM, Supervisor, Node.js and Chromium (for invoice PDF files) must be installed.',
            'Prepare a single domain name and a valid HTTPS certificate; the application runs from release directories (releases, shared, current).',
            'No secret value is written to the repository, to a package or to this guide; secrets live only in the .env file on the server (mode 0640).',
            'On first install, copy the deploy/env.production.example template to .env and fill in the groups below.',
        ],
    ],

    'env' => [
        'app' => ['title' => 'Application', 'note' => 'Identity and address. APP_KEY is generated once. TRUSTED_PROXIES is mandatory behind Nginx; a wildcard that trusts every proxy is rejected. TRUSTED_HOST_ALIASES lists the host names (comma separated) accepted besides APP_URL and the site address; subdomains are not trusted automatically.'],
        'database' => ['title' => 'Database', 'note' => 'A MySQL database and user that belong to this application only. A test database name is rejected in production.'],
        'mail' => ['title' => 'Email (SMTP)', 'note' => 'Outgoing email. The log driver is rejected in production. Credentials can also be entered encrypted in the panel.'],
        'imap' => ['title' => 'Bounce Mailbox (IMAP)', 'note' => 'The mailbox that reads bounce and complaint messages. The mailbox counts as disabled when host and user are empty.'],
        'sms' => ['title' => 'SMS (NetGSM and Twilio)', 'note' => 'Turkish numbers go through NetGSM. SMS_INTERNATIONAL_DRIVER handles numbers abroad. In production SMS_DRIVER must be auto.'],
        'iyzico' => ['title' => 'iyzico', 'note' => 'Turkish lira payments. Point IYZICO_BASE_URL at the live address when going live. IYZICO_SERVER_IP is the server egress address registered with the provider.'],
        'stripe' => ['title' => 'Stripe and Live Mode', 'note' => 'Euro and dollar payments. Turn BILLING_LIVE_MODE on only after live keys are entered; billing:check-config fails when the key type and the mode disagree.'],
        'reverb' => ['title' => 'Realtime Channel (Reverb)', 'note' => 'Panel notifications and the live board. Browsers connect through Nginx using REVERB_HOST and REVERB_PORT; the Reverb process listens locally on the REVERB_SERVER_* values.'],
        'meilisearch' => ['title' => 'Search (Meilisearch)', 'note' => 'SCOUT_DRIVER must be meilisearch in production. Keep the key on the server only; the database driver is enough for development.'],
        'turnstile' => ['title' => 'Bot Verification (Turnstile)', 'note' => 'Used on forms and checkout pages. Its origins must be added to the content security policy (see the CSP group).'],
        'pdf' => ['title' => 'PDF Generation (Chromium)', 'note' => 'Invoice PDF files are produced with Chromium. Give the paths here when the binaries are outside PATH. Containers that run as a non-root user may need LARAVEL_PDF_NO_SANDBOX.'],
        'secrets' => ['title' => 'Backup and License Keys', 'note' => 'The backup encryption key and the directory of the license signing keys. All of them live outside the release directory, readable only by the service user.'],
        'csp' => ['title' => 'Content Security Policy', 'note' => 'The panel and the public site have separate modes: enforce, report-only or off. Separate extra origins with commas. The origins of a configured Turnstile and of the active payment provider are added automatically.'],
    ],

    'webhooks' => [
        'note' => 'The URLs are built from this installation’s root address. Signature verification is mandatory on every endpoint; enter shared secrets identically in the provider dashboard and in the .env file.',
        'iyzico' => 'iyzico payment notification',
        'stripe' => 'Stripe event notification (signing secret STRIPE_WEBHOOK_SECRET)',
        'mailgun' => 'Mailgun delivery and bounce events (COMMS_HOOK_MAILGUN_SIGNING_KEY)',
        'postmark' => 'Postmark delivery and bounce events (COMMS_HOOK_POSTMARK_TOKEN)',
        'twilio' => 'Twilio SMS delivery report (NetGSM reports are pulled by the scheduler and need no URL)',
        'support_inbound' => 'Support inbox: messages forwarded by the mail provider (the mailbox ID is shown in the panel)',
        'csp_report' => 'Browser content security violation reports (your own server; nothing to register)',
    ],

    'blocks' => [
        'verification' => 'Recommended order:',
        'processes' => 'Templates in the repository (fill the placeholders for your server):',
        'backups' => 'Commands:',
        'keys' => 'Commands:',
    ],
    'commands' => [
        'env_check' => 'Validates the production .env file (required keys, permissions, ports, extensions)',
        'billing_check' => 'Checks payment provider keys, live or test mode, the terms and privacy pages in all five languages and the redirect origin',
        'health' => 'Runs the database, queue, scheduler, disk and other health checks',
        'license_keys' => 'Checks that the license signing keys exist and can be decrypted',
        'backup_verify' => 'Restores the latest backup into an empty verification database and checks the counts',
        'lang_check' => 'Checks that the translation files of all five languages are complete and consistent',
        'security_txt' => 'Fills the security.txt contact from the support email and publishes it (writes empty fields only)',
    ],
    'files' => [
        'supervisor' => 'Queue workers (main, monitoring, long jobs) and the Reverb process',
        'cron' => 'Scheduler: schedule:run every minute',
        'nginx' => 'Web server: HTTPS, headers, static assets, Reverb proxy',
        'php_fpm' => 'PHP-FPM pool',
        'php_ini' => 'Production PHP settings',
        'env' => 'Production environment template',
        'deploy' => 'Zero-downtime deploy script',
        'rollback' => 'Roll back to the previous release',
        'keys_setup' => 'Script that installs the license signing keys in the persistent directory',
    ],
    'backup_commands' => [
        'backup' => 'Takes a database and file backup (the scheduler runs it nightly around 02:10)',
        'prune' => 'Lists old backups under the retention policy (remove the flag to delete them)',
        'verify' => 'Restores a backup into the verification database and checks it (scheduled weekly)',
        'restore' => 'Restores a backup into a target database; writing to the live database needs extra confirmation flags',
    ],
    'key_commands' => [
        'generate' => 'Generates a new license signing key pair',
        'status' => 'Lists active and retired keys',
        'rotate' => 'Switches to a new key; the old key stays valid during the transition',
        'retire' => 'Retires the given key',
        'reencrypt' => 'Re-encrypts all encrypted data after an APP_KEY rotation (dry run first)',
    ],

    'processes_notes' => [
        'heading' => 'Process Notes',
        'steps' => [
            'The main queue worker handles the critical, messages, webhooks, default and low queues in that order; monitoring and long jobs have their own workers.',
            'The scheduler needs a single cron line; ops:health runs every minute and doubles as proof that the scheduler is alive.',
            'Restart the workers after every deploy; otherwise they keep running the old code.',
            'HSTS has a single source in Nginx; the HSTS header sent by the application is hidden.',
        ],
    ],
    'backups_notes' => [
        'heading' => 'Backup Notes',
        'steps' => [
            'BACKUP_ENCRYPTION_KEY is mandatory in production and is also kept in a separate safe place; encrypted backups cannot be opened if it is lost.',
            'BACKUP_DIRECTORY is outside the application directory and reachable only by the service user.',
            'Trust a backup only after its restore verification has passed; watch the result on the System Health page of the panel.',
        ],
    ],
    'keys_notes' => [
        'heading' => 'Key Notes',
        'steps' => [
            'When rotating APP_KEY, add the old value to APP_PREVIOUS_KEYS so encrypted data stays readable. Do not remove it until licensing:keys:reencrypt finishes without errors.',
            'License signing private keys live in a persistent directory outside the release directory (deploy/scripts/keys-setup.sh). Hand the public key to the product side only during the release process.',
            'Never put keys in the repository, in chat tools or in email; rotate any key you suspect has leaked right away.',
            'Payment, SMS and email provider secrets live only in the .env file on the server; keep their permissions in the provider dashboards as narrow as possible.',
        ],
    ],

    'security_headers' => [
        'heading' => 'Content Security Policy (CSP)',
        'steps' => [
            'CSP_PANEL_MODE for the panel and CSP_PUBLIC_MODE for the public site are in enforce mode by default.',
            'Public pages are cached, so their inline styles are allowed by hash; pages that are not cached (support, status, offline page) use a per-request nonce.',
            'The panel needs inline script and style because of Filament and Alpine; the object, base, form and frame restrictions still apply.',
            'When adding a new external origin (Turnstile, a payment provider) fill the matching CSP_EXTRA_* key; violations appear in the security log as csp_violation and are collected at /csp-report.',
        ],
    ],
    'discovery_files' => [
        'heading' => 'Discovery Files',
        'steps' => [
            'security.txt: php artisan ops:security-txt:enable fills the contact from the support email in General Settings, sets the expiry within one year and enables the file. Edit it later on the SEO page under Settings; administrators are notified before the expiry date passes.',
            'ads.txt and app-ads.txt are deliberately disabled: this site shows no ads and authorizes no ad sellers. The endpoints return 404 instead of publishing an empty file; enable them on the SEO page when advertising starts.',
            'assetlinks.json: enter the Android app (TWA) package name and signing fingerprint in the PWA settings; the endpoint returns content only when both are set. Take the fingerprint from the app signing page in Play Console.',
        ],
    ],

    'checklist' => [
        'heading' => 'Checklist',
        'steps' => [
            'ops:env:check --extensions --strict reports no errors and no warnings.',
            'billing:check-config is clean; a real card payment and a refund have been tried with iyzico and Stripe.',
            'Provider callback URLs are registered and a test event from each shows up in the Payment Events list.',
            'A test email has been sent over SMTP and a test SMS through NetGSM, and the IMAP mailbox has processed a bounce message.',
            'Reverb is running and a panel notification arrives instantly. Meilisearch indexes are built and search returns results.',
            'An invoice PDF can be produced with Chromium.',
            'Supervisor workers and cron are running; the System Health page is green.',
            'The nightly backup has run and its restore verification passed; the encryption key is stored separately.',
            'License signing keys are installed in the persistent directory (licensing:keys:check).',
            'The security log has no new csp_violation entries; every public page opens without CSP errors in the browser console.',
            'security.txt is enabled and valid; robots.txt, the sitemap and the manifest show the correct domain.',
            'After the first administrator account exists, the ADMIN_EMAIL and ADMIN_PASSWORD lines have been removed from the .env file.',
            'The consent banner only records the visitor’s choice; currently no script is gated by it. If a tracking script is added to the site, the consent check must be built into that script.',
            'The terms and privacy pages are published in every language (checkout consent links to them) and the redirect from checkout to the provider works in the browser without a CSP violation.',
        ],
    ],
];
