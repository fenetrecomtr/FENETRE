<?php

/**
 * Sayıya bağlı iletiler `trans_choice` ile çağrılır; en/de/fr/nl'de tekil ve çoğul biçim ayrı yazılır (Türkçe tek biçim).
 * Bu test, tekil sayıda ("1 licenses" gibi) dilbilgisi hatası çıkmasın diye çağrı yerlerini ve lang biçimini birlikte korur.
 */
const PLURAL_COUNT_KEYS = [
    'api.console.recover_done',
    'cms_panel.redirects.bulk_failed',
    'cms_panel.notifications.copied',
    'comms_channels.commands.digest_more',
    'console.activity_pruned',
    'console.login_attempts_pruned',
    'console.roles_migrated',
    'filters.installations_min',
    'filters.installations_max',
    'license.reencrypt.done',
    'license_panel.actions.suspend.bulk_done',
    'license_panel.actions.decline.bulk_done',
    'pwa.command.generated',
    'search_panel.command.done',
    'site_ops.audit_links.found',
    'support_inbound.commands.polled',
    'support_panel.rules.dry_run_matched',
];

it('writes counted messages with a distinct singular and plural form', function (string $locale) {
    foreach (PLURAL_COUNT_KEYS as $key) {
        $one = trans_choice($key, 1, [], $locale);
        $many = trans_choice($key, 5, [], $locale);

        expect($one)->toContain('1')->not->toContain('|')
            ->and($many)->toContain('5')->not->toContain('|')
            ->and(str_replace('1', '5', $one))->not->toBe($many, "{$locale} {$key}: tekil ve çoğul aynı");
    }
})->with(['en', 'de', 'fr', 'nl']);

it('keeps Turkish as a single form without a plural separator', function () {
    foreach (PLURAL_COUNT_KEYS as $key) {
        expect(trans_choice($key, 1, [], 'tr'))->toContain('1')
            ->and(app('translator')->get($key, [], 'tr'))->not->toContain('|');
    }
});

it('treats zero as singular in French and plural in the other languages', function () {
    expect(trans_choice('console.activity_pruned', 0, [], 'fr'))->toContain('0 entrée')
        ->and(trans_choice('console.activity_pruned', 0, [], 'en'))->toContain('0 activity records');
});
