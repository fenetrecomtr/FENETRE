<?php

use App\Services\Support\Inbound\AttachmentGuard;
use App\Services\Support\Inbound\InboundAttachment;
use App\Support\Media\MediaUploader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

/*
| Dosya yükleme: tür/boyut/yol geçişi. İki giriş vardır: destek ekleri (portal + e-posta, `AttachmentGuard`) ve panel medya
| kütüphanesi (`MediaUploader`). Dosya adı hiçbir zaman dizin ayracı, kontrol karakteri veya yukarı çıkış içermez;
| yürütülebilir/etkin içerik (PHP, SVG, HTML, betik) kabul edilmez.
*/

/** Geçerli 1x1 PNG. */
function tinyPng(): string
{
    return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
}

/** Gerçek (içeriği diskte olan) yüklenmiş dosya: MIME türü sahte istemci adından değil içerikten sezilir. */
function realUpload(string $clientName, string $content): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'upl');
    file_put_contents($path, $content);

    return new UploadedFile($path, $clientName, null, null, true);
}

function guardVerdict(string $name, string $content): object
{
    $guard = app(AttachmentGuard::class);

    return $guard->inspect(new InboundAttachment($guard->safeName($name), $content), $guard->safeName($name));
}

it('normalizes hostile attachment file names to a flat, printable base name', function (string $hostile) {
    $safe = app(AttachmentGuard::class)->safeName($hostile);

    expect($safe)->not->toContain('/')->not->toContain('\\')->not->toContain('..')->not->toMatch('/[\x00-\x1F\x7F]/')
        ->and(strlen($safe))->toBeLessThanOrEqual(150)->and($safe)->not->toBe('');
})->with([
    'unix traversal' => '../../../etc/passwd',
    'windows traversal' => '..\\..\\windows\\system32\\config\\sam',
    'mixed traversal' => '..%2F..%2Fsecret.txt/../x.png',
    'null byte' => "shell.php\0.png",
    'newline' => "a\r\nContent-Disposition: attachment.png",
    'leading dots' => '....hidden',
    'absolute' => '/var/www/html/index.php',
    'very long' => str_repeat('a', 500).'.png',
    'only dots' => '....',
    'empty' => '',
]);

it('rejects executable, active and double-extension attachments', function (string $name) {
    $verdict = guardVerdict($name, '<?php echo 1;');

    expect($verdict->isAccepted())->toBeFalse("{$name} was accepted");
})->with(['shell.php', 'shell.php.jpg', 'shell.PHP', 'shell.phtml', 'shell.phar', 'run.exe', 'run.sh', 'run.js', 'page.html', 'page.htm', 'vector.svg', 'x.htaccess', 'a.jpg.php', 'macro.docm', 'x.lnk', 'x.bat']);

it('rejects content that does not match the declared extension', function (string $name, string $content) {
    expect(guardVerdict($name, $content)->isAccepted())->toBeFalse();
})->with([
    'php as png' => ['photo.png', '<?php system($_GET["c"]); ?>'],
    'html as pdf' => ['report.pdf', '<html><script>alert(1)</script></html>'],
    'png as pdf' => ['report.pdf', 'PNGDATA'],
]);

it('accepts a genuine small image and rejects empty and oversized files', function () {
    config(['support.inbound.attachments.max_bytes' => 1024]);

    expect(guardVerdict('photo.png', tinyPng())->isAccepted())->toBeTrue()
        ->and(guardVerdict('empty.png', '')->isAccepted())->toBeFalse()
        ->and(guardVerdict('big.png', tinyPng().str_repeat("\0", 4096))->isAccepted())->toBeFalse();
});

it('stores media only for image mime types detected from the CONTENT, never from the client name', function (string $name, string $content) {
    Storage::fake(config('media-library.disk_name'));
    $alt = array_fill_keys(array_keys(config('locales.supported')), 'alt');
    $file = realUpload($name, $content);

    expect(fn () => app(MediaUploader::class)->store($file, $alt))->toThrow(InvalidArgumentException::class);
})->with([
    'php named png' => ['photo.png', '<?php system($_GET["c"]); ?>'],
    'svg with script' => ['logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'],
    'html named jpg' => ['photo.jpg', '<html><script>alert(1)</script></html>'],
    'text named webp' => ['photo.webp', 'just text'],
]);

it('stores an uploaded image under a flat sanitized file name even when the client name is a traversal', function () {
    Storage::fake(config('media-library.disk_name'));
    $alt = array_fill_keys(array_keys(config('locales.supported')), 'alt');
    $file = realUpload('../../../public/evil.png', tinyPng());

    $media = app(MediaUploader::class)->store($file, $alt);

    expect($media->file_name)->not->toContain('/')->not->toContain('..')
        ->and($media->getPathRelativeToRoot())->toBe('genel/evil.png');
});

it('does not trust a client-supplied extension on an image upload (extension must follow the detected type)', function () {
    Storage::fake(config('media-library.disk_name'));
    $alt = array_fill_keys(array_keys(config('locales.supported')), 'alt');
    $file = realUpload('shell.php', tinyPng());

    // Yalnız bilinen reddetme istisnası kabul edilir; ilgisiz bir hata "reddedildi" sayılmaz.
    try {
        $stored = app(MediaUploader::class)->store($file, $alt);
    } catch (InvalidArgumentException) {
        $stored = null;
    }

    // Beklenen: yürütülebilir uzantılı ad ya reddedilir ya da algılanan türe göre yeniden adlandırılır.
    expect($stored === null || ! str_ends_with(strtolower($stored->file_name), '.php'))->toBeTrue('an image was stored under a .php name');
});

it('keeps the PHP-FPM location in the web server template limited to the front controller', function () {
    $nginx = (string) file_get_contents(base_path('deploy/nginx/site.conf.example'));

    expect($nginx)->toContain('location = /index.php')->and($nginx)->toMatch('/location ~ \\\\\.php\$\s*\{\s*(?:#[^\n]*\n\s*)*return 404/');
});

it('hands markdown twin addresses to the application and never serves a markdown file from disk', function () {
    $nginx = (string) file_get_contents(base_path('deploy/nginx/site.conf.example'));
    preg_match('/location ~\* \\\.md\$ \{(.*?)\}/s', $nginx, $block);
    preg_match('/location ~\* \\\.\(env[^)]*\)\$/', $nginx, $denied);

    expect(trim($block[1] ?? ''))->toBe('rewrite ^ /index.php last;')
        ->and($denied[0] ?? '')->toContain('env')->not->toContain('md');
});
