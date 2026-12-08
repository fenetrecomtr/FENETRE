<?php

/*
| Nginx şablonu: günlükte jeton/imza kalmaz, yedek güvenlik başlıkları uygulamanınkini ezmez, tanınmayan Host uygulamaya
| ulaşmaz. Nginx kurulu olmayabildiği için `map` blokları burada PCRE ile yorumlanır.
*/

function nginxTemplate(): string
{
    return (string) file_get_contents(base_path('deploy/nginx/site.conf.example'));
}

/** `map $source $<target>` bloğunu Nginx gibi uygular: sırayla ilk eşleşen düzenli ifade, yoksa `default`. */
function nginxMap(string $target, string $value): string
{
    $matched = preg_match('/^map \$[a-z_]+ \$'.$target.' \{\n(.*?)\n\}/ms', nginxTemplate(), $block);
    expect($matched)->toBe(1);

    preg_match_all('/^\s*("(?:[^"]*)"|\'\'|default)\s+(.+);$/m', $block[1], $entries, PREG_SET_ORDER);
    $default = '';

    foreach ($entries as [, $key, $result]) {
        $key = trim($key, '"\'');
        $result = trim($result, '"');

        if ($key === 'default') {
            $default = $result;

            continue;
        }

        $captures = [];
        $isRegex = str_starts_with($key, '~');
        $caseless = str_starts_with($key, '~*');
        $hit = $isRegex
            ? preg_match('`'.substr($key, $caseless ? 2 : 1).'`'.($caseless ? 'i' : ''), $value, $captures) === 1
            : $key === $value;

        if ($hit) {
            return (string) preg_replace_callback('/\$\{?([a-z_]+)\}?/', fn (array $name): string => $captures[$name[1]] ?? $value, $result);
        }
    }

    return (string) preg_replace_callback('/\$[a-z_]+/', fn (): string => $value, $default);
}

it('never writes signatures or tokens of a requested address to the access log', function (string $uri, string $logged) {
    expect(nginxMap('site_log_uri', nginxMap('site_request_path', $uri)))->toBe($logged);
})->with([
    ['/billing/download/01HZXABCDEF?expires=1&signature=secret', '/billing/***'],
    ['/sifre-sifirla/raw-token/', '/sifre-sifirla/***'],
    ['/de/passwort-zuruecksetzen/raw-token/', '/de/passwort-zuruecksetzen/***'],
    ['/en/verify-email/01HZX/?expires=1&signature=secret', '/en/verify-email/***'],
    ['/billing/01HZXABCDEF/invoices?page=2&signature=secret', '/billing/***'],
    ['/hesabim/indir/01HZXABCDEF?expires=1&signature=secret', '/hesabim/***'],
    ['/hesabim/faturalar/01HZXABCDEF/pdf', '/hesabim/***'],
    ['/en/account/invoices/01HZXABCDEF/pdf', '/en/account/***'],
    ['/de/konto/herunterladen/01HZXABCDEF?signature=secret', '/de/konto/***'],
    ['/pay/01HZXABCDEF?signature=secret', '/pay/***'],
    ['/checkout/01HZXABCDEF/return?signature=secret', '/checkout/***'],
    ['/support/t/01HZX/raw-token', '/support/***'],
    ['/de/support/t/01HZX/raw-token', '/de/support/***'],
    ['/preferences/raw.token.value?signature=secret', '/preferences/***'],
    ['/_preview/raw-token', '/_preview/***'],
    ['/account/unlock/12?signature=secret', '/account/unlock/***'],
    ['/status/subscriptions/01HZX/confirm?signature=secret', '/status/subscriptions/***'],
    ['/checkout?plan=pro', '/checkout'],
    ['/blog/?page=2', '/blog/'],
    ['/about/', '/about/'],
]);

it('strips the query and the secret part of the referring address', function (string $referer, string $logged) {
    expect(nginxMap('site_log_referer', nginxMap('site_referer_path', $referer)))->toBe($logged);
})->with([
    ['https://example.test/billing/01HZX/invoices?signature=secret', 'https://example.test/billing/***'],
    ['https://example.test/fr/compte/telecharger/01HZX?signature=secret', 'https://example.test/fr/compte/***'],
    ['https://example.test/en/preferences/raw.token', 'https://example.test/en/preferences/***'],
    ['https://search.example/?q=word#frag', 'https://search.example/'],
    ['-', '-'],
]);

it('logs only the masked values', function () {
    preg_match('/^log_format site_main (.*?);$/ms', nginxTemplate(), $format);

    expect($format[1])->toContain('$site_log_uri')->toContain('$site_log_referer')
        ->not->toMatch('/\$request(?![_a-z])/')->not->toContain('$request_uri')->not->toContain('$http_referer');
});

it('adds the fallback security headers only when the application sent none', function () {
    expect(nginxMap('site_referrer_fallback', ''))->toBe('strict-origin-when-cross-origin')
        ->and(nginxMap('site_referrer_fallback', 'no-referrer'))->toBe('')
        ->and(nginxMap('site_nosniff_fallback', ''))->toBe('nosniff')
        ->and(nginxMap('site_nosniff_fallback', 'nosniff'))->toBe('')
        ->and(nginxTemplate())->toContain('add_header Referrer-Policy $site_referrer_fallback always;')
        ->toContain('add_header X-Content-Type-Options $site_nosniff_fallback always;');
});

it('never hands a request with an unknown Host to the application', function () {
    expect(substr_count(nginxTemplate(), 'default_server;'))->toBe(4)
        ->and(nginxTemplate())->toContain('ssl_reject_handshake on;')
        ->toContain('return 301 https://{{DOMAIN}}$request_uri;')
        ->not->toContain('return 301 https://$host');
});
