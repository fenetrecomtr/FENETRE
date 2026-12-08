<?php

use App\Services\Support\EmailSanitizer;

it('removes scripts, event handlers, styles and tracking images', function () {
    $html = '<p onclick="steal()">Hello <strong>team</strong></p><script>alert(1)</script><style>p{display:none}</style>'
        .'<img src="https://tracker.example/pixel.gif"><iframe src="https://evil.example"></iframe>';

    $clean = (new EmailSanitizer)->sanitize($html);

    expect($clean)->toContain('<strong>team</strong>')
        ->not->toContain('script')
        ->not->toContain('onclick')
        ->not->toContain('<style')
        ->not->toContain('<img')
        ->not->toContain('iframe')
        ->not->toContain('tracker.example');
});

it('only keeps https and mailto links and hardens them', function () {
    $clean = (new EmailSanitizer)->sanitize(
        '<a href="javascript:alert(1)">bad</a> <a href="data:text/html;base64,AAAA">data</a> <a href="https://example.com/x">ok</a> <a href="mailto:a@example.com">mail</a>',
    );

    expect($clean)->not->toContain('javascript:')
        ->not->toContain('data:')
        ->toContain('href="https://example.com/x"')
        ->toContain('href="mailto:a&#64;example.com"')
        ->toContain('rel="noopener noreferrer nofollow"')
        ->toContain('target="_blank"');
});

it('turns html into readable plain text', function () {
    $text = (new EmailSanitizer)->toPlainText('<p>First line</p><p>Second&nbsp;line<br>third</p><script>x()</script>');

    expect($text)->toContain('First line')->toContain('third')->not->toContain('x()')->not->toContain('<p>');
});
