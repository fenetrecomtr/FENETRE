<?php

namespace App\Services\Comms\Dns;

use Illuminate\Support\Str;

/**
 * Gönderen alan adının e-posta kimlik doğrulama kayıtlarını denetler: SPF, DKIM (her seçici için) ve DMARC.
 * Alan adı `comms.mail.dns.domain` ayarından, yoksa `mail.from.address` alan adından gelir; hiçbir alan adı kodda yazılı değildir.
 * Ağ erişimi `DnsResolver` ile soyutlanmıştır.
 */
class MailDnsChecker
{
    public function __construct(private readonly DnsResolver $resolver) {}

    /** Denetlenecek alan adı; belirlenemezse null. */
    public function domain(): ?string
    {
        $configured = (string) config('comms.mail.dns.domain');

        if ($configured !== '') {
            return strtolower($configured);
        }

        $from = (string) config('mail.from.address');

        return str_contains($from, '@') ? strtolower(Str::afterLast($from, '@')) : null;
    }

    /** @return list<DnsCheckItem> */
    public function check(?string $domain = null): array
    {
        $domain ??= $this->domain();

        if ($domain === null || $domain === '') {
            return [new DnsCheckItem('domain', DnsCheckItem::MISSING, '-', 'comms_channels.dns.no_domain')];
        }

        return [
            $this->spf($domain),
            ...$this->dkim($domain),
            $this->dmarc($domain),
        ];
    }

    /** @param  list<DnsCheckItem>  $items */
    public static function healthy(array $items): bool
    {
        return array_all($items, fn (DnsCheckItem $item): bool => $item->passed());
    }

    private function spf(string $domain): DnsCheckItem
    {
        $records = array_values(array_filter(
            $this->resolver->txt($domain),
            fn (string $txt): bool => preg_match('/^v=spf1(\s|$)/i', trim($txt)) === 1,
        ));

        if ($records === []) {
            return new DnsCheckItem('spf', DnsCheckItem::MISSING, $domain, 'comms_channels.dns.spf_missing');
        }

        if (count($records) > 1) {
            return new DnsCheckItem('spf', DnsCheckItem::MISSING, $domain, 'comms_channels.dns.spf_multiple');
        }

        // `+all` ve `?all` herkese izin verir; `~all` (yumuşak) ve `-all` (sert) kabul edilir.
        if (preg_match('/(^|\s)[+?]?all(\s|$)/i', $records[0]) === 1) {
            return new DnsCheckItem('spf', DnsCheckItem::WARNING, $domain, 'comms_channels.dns.spf_permissive');
        }

        return new DnsCheckItem('spf', DnsCheckItem::OK, $domain, 'comms_channels.dns.spf_ok');
    }

    /** @return list<DnsCheckItem> */
    private function dkim(string $domain): array
    {
        $selectors = array_values(array_filter(array_map('trim', (array) config('comms.mail.dns.dkim_selectors', []))));

        if ($selectors === []) {
            return [new DnsCheckItem('dkim', DnsCheckItem::WARNING, $domain, 'comms_channels.dns.dkim_no_selector')];
        }

        return array_map(function (string $selector) use ($domain): DnsCheckItem {
            $host = "{$selector}._domainkey.{$domain}";
            $valid = array_filter(
                $this->resolver->txt($host),
                fn (string $txt): bool => preg_match('/\bp=[A-Za-z0-9+\/=]{16,}/', $txt) === 1,
            );

            return $valid === []
                ? new DnsCheckItem('dkim', DnsCheckItem::MISSING, $host, 'comms_channels.dns.dkim_missing', ['selector' => $selector])
                : new DnsCheckItem('dkim', DnsCheckItem::OK, $host, 'comms_channels.dns.dkim_ok', ['selector' => $selector]);
        }, $selectors);
    }

    private function dmarc(string $domain): DnsCheckItem
    {
        $host = '_dmarc.'.$domain;
        $records = array_values(array_filter(
            $this->resolver->txt($host),
            fn (string $txt): bool => preg_match('/^v=DMARC1\s*;/i', trim($txt)) === 1,
        ));

        if ($records === []) {
            return new DnsCheckItem('dmarc', DnsCheckItem::MISSING, $host, 'comms_channels.dns.dmarc_missing');
        }

        if (preg_match('/\bp=(quarantine|reject)\b/i', $records[0]) !== 1) {
            return new DnsCheckItem('dmarc', DnsCheckItem::WARNING, $host, 'comms_channels.dns.dmarc_monitoring_only');
        }

        return new DnsCheckItem('dmarc', DnsCheckItem::OK, $host, 'comms_channels.dns.dmarc_ok');
    }
}
