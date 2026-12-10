<?php

namespace App\Support\Ops\Guide;

/**
 * Operatör kurulum rehberinin tek kaynağı.
 *
 * Rehber üç yüzeyde aynı içerikle görünür: `php artisan ops:guide`, yönetim panelindeki "Kurulum Rehberi" sayfası
 * ve `blueprints/operator-rehberi.md` kopyası. Her yüzey bu sınıfın ürettiği bölümleri kendi biçiminde çizer.
 *
 * Kurallar:
 *  - Hiçbir ortam değeri okunmaz ya da yazılmaz; yalnız anahtar ADLARI listelenir (sır sızmaz).
 *  - Adresler yönlendirme tablosundan üretilir (alan adı ve yol koda yazılmaz).
 *  - Metinler `lang/{dil}/ops_guide.php` dosyasındadır; bu sınıf yalnız yapıyı kurar.
 *
 * Bölüm biçimi: `['id', 'title', 'intro', 'blocks']`. Blok iki türdendir:
 *  - `rows`: `['heading', 'note', 'kind' => 'rows', 'rows' => list<array{0: string, 1: string}>]` (kod, açıklama)
 *  - `steps`: `['heading', 'note', 'kind' => 'steps', 'steps' => list<string>]`
 *
 * @phpstan-type Block array{heading: string, note: string, kind: 'rows'|'steps', rows: list<array{0: string, 1: string}>, steps: list<string>}
 * @phpstan-type Section array{id: string, title: string, intro: string, blocks: list<Block>}
 */
final class OperatorGuide
{
    /**
     * Ortam anahtarı grupları: grup kimliği => anahtar adları. Başlık ve açıklama dil dosyasından gelir.
     *
     * @var array<string, list<string>>
     */
    private const ENV_GROUPS = [
        'app' => ['APP_KEY', 'APP_URL', 'APP_ENV', 'APP_DEBUG', 'TRUSTED_PROXIES', 'TRUSTED_HOST_ALIASES'],
        'database' => ['DB_HOST', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD'],
        'mail' => ['MAIL_MAILER', 'MAIL_HOST', 'MAIL_PORT', 'MAIL_USERNAME', 'MAIL_PASSWORD', 'MAIL_FROM_ADDRESS'],
        'imap' => ['COMMS_INBOUND_HOST', 'COMMS_INBOUND_PORT', 'COMMS_INBOUND_ENCRYPTION', 'COMMS_INBOUND_USERNAME', 'COMMS_INBOUND_PASSWORD', 'COMMS_INBOUND_FOLDER'],
        'sms' => ['SMS_DRIVER', 'NETGSM_USERCODE', 'NETGSM_PASSWORD', 'NETGSM_HEADER', 'SMS_INTERNATIONAL_DRIVER', 'TWILIO_ACCOUNT_SID', 'TWILIO_AUTH_TOKEN', 'TWILIO_FROM'],
        'iyzico' => ['IYZICO_API_KEY', 'IYZICO_SECRET_KEY', 'IYZICO_BASE_URL', 'IYZICO_SERVER_IP', 'IYZICO_REDIRECT_ORIGIN'],
        'stripe' => ['STRIPE_SECRET_KEY', 'STRIPE_WEBHOOK_SECRET', 'STRIPE_REDIRECT_ORIGIN', 'BILLING_LIVE_MODE'],
        'reverb' => ['BROADCAST_CONNECTION', 'PANEL_REALTIME_ENABLED', 'REVERB_APP_ID', 'REVERB_APP_KEY', 'REVERB_APP_SECRET', 'REVERB_HOST', 'REVERB_PORT', 'REVERB_SCHEME', 'REVERB_SERVER_HOST', 'REVERB_SERVER_PORT'],
        'meilisearch' => ['SCOUT_DRIVER', 'MEILISEARCH_HOST', 'MEILISEARCH_KEY'],
        'turnstile' => ['TURNSTILE_ENABLED', 'TURNSTILE_SITE_KEY', 'TURNSTILE_SECRET_KEY', 'BILLING_REQUIRE_TURNSTILE'],
        'pdf' => ['LARAVEL_PDF_NODE_BINARY', 'LARAVEL_PDF_CHROME_PATH', 'LARAVEL_PDF_NO_SANDBOX', 'LARAVEL_PDF_TEMP_PATH'],
        'secrets' => ['BACKUP_ENCRYPTION_KEY', 'BACKUP_DIRECTORY', 'LICENSE_SIGNING_KEYS_DIRECTORY', 'LICENSE_SIGNING_PASSPHRASE_FILE'],
        'csp' => ['CSP_PANEL_MODE', 'CSP_PUBLIC_MODE', 'CSP_REPORT_URI', 'CSP_EXTRA_SCRIPT_SOURCES', 'CSP_EXTRA_FRAME_SOURCES', 'CSP_EXTRA_CONNECT_SOURCES', 'CSP_EXTRA_FORM_ACTION_SOURCES'],
    ];

    /** Doğrulama komutları (kimlik => komut). */
    private const VERIFY_COMMANDS = [
        'env_check' => 'php artisan ops:env:check --extensions --strict',
        'billing_check' => 'php artisan billing:check-config',
        'health' => 'php artisan ops:health',
        'license_keys' => 'php artisan licensing:keys:check',
        'backup_verify' => 'php artisan ops:backup:verify',
        'lang_check' => 'php artisan lang:check',
        'security_txt' => 'php artisan ops:security-txt:enable',
    ];

    /** Dağıtım şablonları (kimlik => depodaki yol). */
    private const DEPLOY_FILES = [
        'supervisor' => 'deploy/supervisor/site.conf.example',
        'cron' => 'deploy/cron/site.cron.example',
        'nginx' => 'deploy/nginx/site.conf.example',
        'php_fpm' => 'deploy/php/fpm-pool.conf.example',
        'php_ini' => 'deploy/php/php-production.ini.example',
        'env' => 'deploy/env.production.example',
        'deploy' => 'deploy/scripts/deploy.sh',
        'rollback' => 'deploy/scripts/rollback.sh',
        'keys_setup' => 'deploy/scripts/keys-setup.sh',
    ];

    /** Yedekleme komutları (kimlik => komut). */
    private const BACKUP_COMMANDS = [
        'backup' => 'php artisan ops:backup --type=full',
        'prune' => 'php artisan ops:backup:prune --dry-run',
        'verify' => 'php artisan ops:backup:verify',
        'restore' => 'php artisan ops:restore',
    ];

    /** Anahtar yönetimi komutları (kimlik => komut). */
    private const KEY_COMMANDS = [
        'generate' => 'php artisan licensing:keys:generate',
        'status' => 'php artisan licensing:keys:status',
        'rotate' => 'php artisan licensing:keys:rotate',
        'retire' => 'php artisan licensing:keys:retire {kid}',
        'reencrypt' => 'php artisan licensing:keys:reencrypt --dry-run',
    ];

    /**
     * Tüm bölümler, okuma sırasıyla.
     *
     * @return list<Section>
     */
    public function sections(): array
    {
        return [
            $this->section('requirements', [$this->requirementsBlock()]),
            $this->section('environment', $this->environmentBlocks()),
            $this->section('webhooks', [$this->webhookBlock()]),
            $this->section('verification', [$this->rowsBlock('verification', self::VERIFY_COMMANDS, 'commands')]),
            $this->section('processes', [$this->rowsBlock('processes', self::DEPLOY_FILES, 'files'), $this->stepsBlock('processes_notes')]),
            $this->section('backups', [$this->rowsBlock('backups', self::BACKUP_COMMANDS, 'backup_commands'), $this->stepsBlock('backups_notes')]),
            $this->section('keys', [$this->rowsBlock('keys', self::KEY_COMMANDS, 'key_commands'), $this->stepsBlock('keys_notes')]),
            $this->section('security', [$this->stepsBlock('security_headers'), $this->stepsBlock('discovery_files')]),
            $this->section('checklist', [$this->stepsBlock('checklist')]),
        ];
    }

    /**
     * Rehberi Markdown olarak üretir (komut çıktısı ve `blueprints/` kopyası için).
     */
    public function markdown(): string
    {
        $lines = ['# '.__('ops_guide.title'), '', __('ops_guide.description'), ''];

        foreach ($this->sections() as $number => $section) {
            $lines[] = '## '.($number + 1).'. '.$section['title'];
            $lines[] = '';
            $lines[] = $section['intro'];
            $lines[] = '';

            foreach ($section['blocks'] as $block) {
                if ($block['heading'] !== '') {
                    $lines[] = '### '.$block['heading'];
                    $lines[] = '';
                }

                if ($block['note'] !== '') {
                    $lines[] = $block['note'];
                    $lines[] = '';
                }

                if ($block['kind'] === 'steps') {
                    foreach ($block['steps'] as $index => $step) {
                        $lines[] = ($index + 1).'. '.$step;
                    }
                } else {
                    foreach ($block['rows'] as $row) {
                        $lines[] = '- `'.$row[0].'`'.($row[1] !== '' ? ' - '.$row[1] : '');
                    }
                }

                $lines[] = '';
            }
        }

        return rtrim(implode("\n", $lines))."\n";
    }

    /**
     * Bölüm iskeleti: başlık ve giriş dil dosyasından gelir.
     *
     * @param  list<Block>  $blocks
     * @return Section
     */
    private function section(string $id, array $blocks): array
    {
        return [
            'id' => $id,
            'title' => (string) __("ops_guide.sections.{$id}.title"),
            'intro' => (string) __("ops_guide.sections.{$id}.intro"),
            'blocks' => $blocks,
        ];
    }

    /**
     * Gereksinimler: PHP uzantıları yapılandırmadan, adımlar dil dosyasından.
     *
     * @return Block
     */
    private function requirementsBlock(): array
    {
        $extensions = implode(', ', (array) config('ops.deploy.php_extensions'));

        return [
            'heading' => '',
            'note' => (string) __('ops_guide.requirements.extensions', ['list' => $extensions]),
            'kind' => 'steps',
            'rows' => [],
            'steps' => $this->lines('requirements.steps'),
        ];
    }

    /**
     * Her ortam grubu için bir blok: anahtar adları (değer yok) ve grubun açıklaması.
     *
     * @return list<Block>
     */
    private function environmentBlocks(): array
    {
        $blocks = [];

        foreach (self::ENV_GROUPS as $group => $keys) {
            $blocks[] = [
                'heading' => (string) __("ops_guide.env.{$group}.title"),
                'note' => (string) __("ops_guide.env.{$group}.note"),
                'kind' => 'rows',
                'rows' => array_map(fn (string $key): array => [$key, ''], $keys),
                'steps' => [],
            ];
        }

        return $blocks;
    }

    /**
     * Sağlayıcıların çağıracağı adresler: yönlendirme tablosundan, kurulumun kendi köküyle.
     *
     * @return Block
     */
    private function webhookBlock(): array
    {
        $rows = [
            [route('hooks.billing.payments', ['driver' => 'iyzico']), __('ops_guide.webhooks.iyzico')],
            [route('hooks.billing.payments', ['driver' => 'stripe']), __('ops_guide.webhooks.stripe')],
            [route('hooks.comms.mail', ['provider' => 'mailgun']), __('ops_guide.webhooks.mailgun')],
            [route('hooks.comms.mail', ['provider' => 'postmark']), __('ops_guide.webhooks.postmark')],
            [route('hooks.comms.sms', ['driver' => 'twilio']), __('ops_guide.webhooks.twilio')],
            [str_replace('MAILBOX', '{mailbox}', route('support.inbound', ['mailbox' => 'MAILBOX'])), __('ops_guide.webhooks.support_inbound')],
            [route('ops.csp-report'), __('ops_guide.webhooks.csp_report')],
        ];

        return [
            'heading' => '',
            'note' => (string) __('ops_guide.webhooks.note'),
            'kind' => 'rows',
            'rows' => array_map(fn (array $row): array => [(string) $row[0], (string) $row[1]], $rows),
            'steps' => [],
        ];
    }

    /**
     * Kod + açıklama satırları bloğu (açıklamalar `ops_guide.{namespace}.{id}`).
     *
     * @param  array<string, string>  $items  kimlik => kod
     * @return Block
     */
    private function rowsBlock(string $heading, array $items, string $namespace): array
    {
        $rows = [];

        foreach ($items as $id => $code) {
            $rows[] = [$code, (string) __("ops_guide.{$namespace}.{$id}")];
        }

        return [
            'heading' => '',
            'note' => (string) __("ops_guide.blocks.{$heading}"),
            'kind' => 'rows',
            'rows' => $rows,
            'steps' => [],
        ];
    }

    /**
     * Numaralı adım bloğu: başlık ve adımlar `ops_guide.{anahtar}` altındadır.
     *
     * @return Block
     */
    private function stepsBlock(string $key): array
    {
        return [
            'heading' => (string) __("ops_guide.{$key}.heading"),
            'note' => '',
            'kind' => 'steps',
            'rows' => [],
            'steps' => $this->lines("{$key}.steps"),
        ];
    }

    /**
     * Dil dosyasından metin listesi.
     *
     * @return list<string>
     */
    private function lines(string $key): array
    {
        return array_values(array_map('strval', (array) trans("ops_guide.{$key}")));
    }
}
