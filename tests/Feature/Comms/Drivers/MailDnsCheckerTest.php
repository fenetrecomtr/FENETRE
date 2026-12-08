<?php

use App\Services\Comms\Dns\DnsCheckItem;
use App\Services\Comms\Dns\DnsResolver;
use App\Services\Comms\Dns\MailDnsChecker;

/** @param  array<string, list<string>>  $zone */
function dnsChecker(array $zone): MailDnsChecker
{
    return new MailDnsChecker(new class($zone) implements DnsResolver
    {
        /** @param  array<string, list<string>>  $zone */
        public function __construct(private readonly array $zone) {}

        public function txt(string $host): array
        {
            return $this->zone[$host] ?? [];
        }
    });
}

/** @param  list<DnsCheckItem>  $items */
function dnsStatuses(array $items): array
{
    return collect($items)->mapWithKeys(fn (DnsCheckItem $item) => [$item->check.':'.$item->host => $item->status])->all();
}

beforeEach(fn () => config(['comms.mail.dns.dkim_selectors' => ['s1']]));

it('passes a fully configured domain', function () {
    $items = dnsChecker([
        'example.test' => ['v=spf1 include:_spf.mail.test -all'],
        's1._domainkey.example.test' => ['v=DKIM1; k=rsa; p=MIGfMA0GCSqGSIb3DQEBAQUAA4GNADCBiQKBgQC'],
        '_dmarc.example.test' => ['v=DMARC1; p=reject; rua=mailto:d@example.test'],
    ])->check('example.test');

    expect(MailDnsChecker::healthy($items))->toBeTrue()->and($items)->toHaveCount(3);
});

it('reports every missing record', function () {
    $items = dnsChecker([])->check('example.test');

    expect(dnsStatuses($items))->toBe([
        'spf:example.test' => 'missing',
        'dkim:s1._domainkey.example.test' => 'missing',
        'dmarc:_dmarc.example.test' => 'missing',
    ])->and(MailDnsChecker::healthy($items))->toBeFalse();
});

it('warns about weak policies and rejects duplicate SPF', function () {
    $weak = dnsChecker([
        'example.test' => ['v=spf1 +all'],
        '_dmarc.example.test' => ['v=DMARC1; p=none'],
    ])->check('example.test');
    $duplicate = dnsChecker(['example.test' => ['v=spf1 -all', 'v=spf1 ~all']])->check('example.test');

    expect(dnsStatuses($weak)['spf:example.test'])->toBe('warning')
        ->and(dnsStatuses($weak)['dmarc:_dmarc.example.test'])->toBe('warning')
        ->and(dnsStatuses($duplicate)['spf:example.test'])->toBe('missing');
});

it('derives the domain from the sender address and renders messages', function () {
    config(['mail.from.address' => 'noreply@Example.Test', 'comms.mail.dns.domain' => '']);
    $checker = dnsChecker([]);

    expect($checker->domain())->toBe('example.test')
        ->and($checker->check()[0]->message())->not->toStartWith('comms_channels.');

    config(['mail.from.address' => '', 'comms.mail.dns.domain' => '']);
    expect(dnsChecker([])->check()[0]->check)->toBe('domain');
});
