<?php

use App\Support\DesignSystem\FieldAria;
use App\Support\DesignSystem\SafeHref;
use Illuminate\View\ComponentAttributeBag;

it('keeps safe addresses and neutralises script schemes', function (mixed $href, string $expected) {
    expect(SafeHref::clean($href))->toBe($expected);
})->with([
    'internal path' => ['/iletisim/', '/iletisim/'],
    'query only' => ['?page=2', '?page=2'],
    'fragment' => ['#main', '#main'],
    'https' => ['https://example.org/x', 'https://example.org/x'],
    'mailto' => ['mailto:a@example.org', 'mailto:a@example.org'],
    'trimmed' => ['  /yol/  ', '/yol/'],
    'javascript' => ['javascript:alert(1)', '#'],
    'mixed case' => ['JaVaScRiPt:alert(1)', '#'],
    'padded' => ["  \tjavascript:alert(1)", '#'],
    'tab inside scheme' => ["java\tscript:alert(1)", '#'],
    'newline inside scheme' => ["java\nscript:alert(1)", '#'],
    'data' => ['data:text/html,x', '#'],
    'vbscript' => ['vbscript:x', '#'],
    'null' => [null, '#'],
    'empty' => ['', '#'],
]);

it('builds external link attributes in one place', function () {
    expect(SafeHref::attributes('https://example.org/', true, true))->toBe([
        'href' => 'https://example.org/',
        'aria-current' => 'page',
        'target' => '_blank',
        'rel' => 'noopener noreferrer',
    ])->and(SafeHref::attributes('/yol/'))->toBe([
        'href' => '/yol/',
        'aria-current' => null,
        'target' => null,
        'rel' => null,
    ]);
});

it('derives control aria attributes from the surrounding field', function () {
    $own = new ComponentAttributeBag(['id' => 'mail', 'aria-describedby' => 'extra']);
    $other = new ComponentAttributeBag(['id' => 'baska']);

    expect(FieldAria::attributes($own, 'mail', 'Yardim', 'Hata'))->toBe(['aria-invalid' => 'true', 'aria-describedby' => 'extra mail-help mail-error'])
        ->and(FieldAria::attributes($own, 'mail', null, null))->toBe(['aria-invalid' => null, 'aria-describedby' => 'extra'])
        ->and(FieldAria::attributes($own, 'mail', null, null, true)['aria-invalid'])->toBe('true')
        ->and(FieldAria::attributes($other, 'mail', 'Yardim', 'Hata'))->toBe(['aria-invalid' => null, 'aria-describedby' => null])
        ->and(FieldAria::attributes($own, null, 'Yardim', 'Hata'))->toBe(['aria-invalid' => null, 'aria-describedby' => 'extra']);
});
