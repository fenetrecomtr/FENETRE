<?php

use Tests\Support\ProjectFiles;

/*
| Sır hijyeni: parola, anahtar ve belirteçler dosyalara yazılmaz. `.env.example` sırsızdır; sırlar yalnızca
| `.env`, `auth.json` ve proje dışı anahtar dizinindedir ve sürüm denetimine girmez.
*/

/** Değeri sır sayılan ortam anahtarı adları. */
const ARCH_SECRET_KEY_PATTERN = '/(PASSWORD|PASSWD|SECRET|TOKEN|PRIVATE|CREDENTIAL|SALT|API_KEY|_KEY)$|^APP_KEY$/';

it('keeps every secret in .env.example empty', function () {
    foreach (ProjectFiles::envExample() as $key => $value) {
        if (preg_match(ARCH_SECRET_KEY_PATTERN, $key) !== 1) {
            continue;
        }

        // Boş değer, açık "null" ya da başka bir anahtara başvuru (${...}) sır taşımaz.
        $safe = $value === '' || strtolower($value) === 'null' || str_starts_with($value, '${');

        expect($safe)->toBeTrue("Sır olması muhtemel değer .env.example içinde: {$key}");
    }
});

it('does not enable debug or production flags in .env.example', function () {
    $entries = ProjectFiles::envExample();

    expect($entries['APP_KEY'] ?? '')->toBe('')
        ->and($entries['APP_ENV'] ?? 'local')->not->toBe('production')
        ->and($entries['DB_CONNECTION'] ?? '')->toBe('mysql');
});

it('contains no key material or provider credential in source files', function () {
    $patterns = [
        '/-----BEGIN (?:RSA |EC |DSA |OPENSSH |ENCRYPTED )?PRIVATE KEY-----/',
        '/\bAKIA[0-9A-Z]{16}\b/',
        '/\b(?:sk|rk)_(?:live|test)_[A-Za-z0-9]{16,}/',
        '/\bgh[pousr]_[A-Za-z0-9]{30,}/',
        '/\bxox[abprs]-[A-Za-z0-9-]{10,}/',
        '/"password"\s*:\s*"[^"]+"/',
    ];

    $files = [
        ...ProjectFiles::sources(['php', 'js', 'json']),
        ...ProjectFiles::in(['resources', 'public'], ['php', 'js', 'json']),
        'composer.json', 'package.json', '.env.example', 'phpunit.xml', 'README.md',
    ];

    foreach (array_unique($files) as $file) {
        foreach ($patterns as $pattern) {
            expect(preg_match($pattern, ProjectFiles::read($file)))->toBe(0, "Sır deseni bulundu: {$file}");
        }
    }
});

it('never gives a secret environment key a literal default inside config files', function () {
    $pattern = "/env\(\s*'[A-Z0-9_]*(?:PASSWORD|SECRET|TOKEN|PRIVATE_KEY|API_KEY)'\s*,\s*'[^']+'/";

    foreach (ProjectFiles::in(['config'], ['php']) as $file) {
        expect(preg_match($pattern, ProjectFiles::read($file)))->toBe(0, "Sır anahtarına sabit varsayılan: {$file}");
    }
});

it('keeps secret files out of version control and the distribution package', function () {
    $ignore = ProjectFiles::read('.gitignore');
    $attributes = ProjectFiles::read('.gitattributes');

    foreach (['.env', 'auth.json'] as $path) {
        expect($ignore)->toMatch('/^\/?'.preg_quote($path, '/').'$/m');
    }

    expect($attributes)->toContain('/auth.json export-ignore');
});

it('holds no private key in storage, public or the bootstrap cache', function () {
    foreach (ProjectFiles::in(['storage/app', 'public']) as $file) {
        if (filesize(base_path($file)) < 2_000_000) {
            expect(ProjectFiles::read($file))->not->toMatch('/-----BEGIN [A-Z ]*PRIVATE KEY-----/', $file);
        }
    }
});
