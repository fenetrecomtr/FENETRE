<?php

use App\Support\Seo\Geo\Validation\SecurityContactRule;

// RFC 9116 Contact: yalnızca geçerli e-posta, telefon ve https adresi; çıplak değerler önce mailto:/tel: biçimine çevrilir.
it('accepts valid e-mail, phone and https contacts', function (string $contact) {
    expect(SecurityContactRule::isValid($contact))->toBeTrue();
})->with([
    'bare email' => 'security@example.com',
    'mailto' => 'mailto:security@example.com',
    'bare phone' => '+90 500 000 00 00',
    'tel uri' => 'tel:+905000000000',
    'https url' => 'https://example.com/report',
]);

it('rejects values that only look like a phone number or are otherwise malformed', function (string $contact) {
    expect(SecurityContactRule::isValid($contact))->toBeFalse();
})->with([
    'date-like text' => '2027-06-01T01:27',
    'plain words' => 'call me maybe',
    'bad email' => 'mailto:not-an-email',
    'email without domain' => 'user@',
    'http' => 'http://example.com',
    'https without host' => 'https://',
    'javascript scheme' => 'javascript:alert(1)',
    'line feed' => "security@example.com\nPolicy: https://evil.example",
    'carriage return' => "https://example.com/a\rb",
    'empty' => '',
]);
