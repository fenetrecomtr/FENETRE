<?php

use App\Services\Support\Inbound\AttachmentGuard;
use App\Services\Support\Inbound\InboundAttachment;

$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');

it('accepts a genuine image and a plain text file', function () use ($png) {
    $guard = app(AttachmentGuard::class);

    expect($guard->inspect(new InboundAttachment('a.png', $png), 'a.png')->isAccepted())->toBeTrue()
        ->and($guard->inspect(new InboundAttachment('log.txt', "line 1\nline 2\n"), 'log.txt')->isAccepted())->toBeTrue();
});

it('rejects with the right reason', function (string $name, string $content, string $reason) {
    $verdict = app(AttachmentGuard::class)->inspect(new InboundAttachment($name, $content), $name);

    expect($verdict->rejection)->toBe($reason);
})->with([
    'executable extension' => ['setup.exe', 'MZ....', 'blocked_extension'],
    'double extension' => ['shell.php.png', 'x', 'blocked_extension'],
    'svg' => ['logo.svg', '<svg/>', 'blocked_extension'],
    'unknown extension' => ['data.bin', 'abc', 'extension_not_allowed'],
    'no extension' => ['README', 'abc', 'extension_not_allowed'],
    'empty' => ['a.txt', '', 'empty'],
    'html in txt' => ['a.txt', '<html><body>x</body></html>', 'mime_mismatch'],
    'php in png' => ['a.png', '<?php echo 1;', 'mime_mismatch'],
    'eicar' => ['eicar.txt', 'X5O!P%@AP[4\PZX54(P^)7CC)7}$EICAR-STANDARD-ANTIVIRUS-TEST-FILE!$H+H*', 'suspicious_content'],
]);

it('enforces size, count and total limits', function () use ($png) {
    config(['support.inbound.attachments.max_bytes' => 10]);
    $guard = app(AttachmentGuard::class);
    expect($guard->inspect(new InboundAttachment('a.png', $png), 'a.png')->rejection)->toBe('too_large');

    config(['support.inbound.attachments.max_bytes' => 1000, 'support.inbound.attachments.max_count' => 1]);
    $results = $guard->inspectAll([new InboundAttachment('a.png', $png), new InboundAttachment('b.png', $png)]);
    expect($results[0]['verdict']->isAccepted())->toBeTrue()->and($results[1]['verdict']->rejection)->toBe('too_many');

    config(['support.inbound.attachments.max_count' => 10, 'support.inbound.attachments.max_total_bytes' => strlen($png) + 5]);
    $results = $guard->inspectAll([new InboundAttachment('a.png', $png), new InboundAttachment('b.png', $png)]);
    expect($results[1]['verdict']->rejection)->toBe('total_too_large');
});

it('keeps original names but strips paths and control characters', function () {
    $guard = app(AttachmentGuard::class);

    expect($guard->safeName('../../etc/passwd.txt'))->toBe('passwd.txt')
        ->and($guard->safeName('C:\\temp\\rapor.pdf'))->toBe('rapor.pdf')
        ->and($guard->safeName('.htaccess'))->toBe('htaccess')
        ->and($guard->safeName("ekran\x00görüntüsü.png"))->toBe('ekrangörüntüsü.png')
        ->and($guard->safeName('///'))->toBe('attachment');
});
