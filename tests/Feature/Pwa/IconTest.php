<?php

use App\Models\PwaAsset;
use App\Settings\GeneralSettings;
use App\Settings\PwaSettings;
use App\Support\Pwa\BuildFingerprint;
use App\Support\Pwa\IconRenderer;
use App\Support\Pwa\IconSet;
use App\Support\Pwa\IconStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

beforeEach(function () {
    Storage::fake('public');
    // Her test kendi ikon dizinini kullanır: paralel işçiler paylaşılan kökü silip sayımları bozmaz.
    config(['pwa.icon_directory' => 'pwa/icons-test-'.bin2hex(random_bytes(4))]);
});

afterEach(function () {
    File::deleteDirectory(storage_path('app/'.config('pwa.icon_directory')));
});

/** Verilen PNG baytlarını GD görüntüsüne çevirir. */
function decodePng(string $bytes): GdImage
{
    return imagecreatefromstring($bytes);
}

/** (x, y) pikselinin [r, g, b, a(0-127)] değeri. */
function pixelAt(GdImage $image, int $x, int $y): array
{
    $rgba = imagecolorat($image, $x, $y);

    return [($rgba >> 16) & 255, ($rgba >> 8) & 255, $rgba & 255, ($rgba >> 24) & 127];
}

it('renders every icon of the set at its declared size as a valid png', function () {
    $renderer = app(IconRenderer::class);

    foreach (IconSet::all() as $name => ['size' => $size]) {
        $bytes = $renderer->render($name);

        expect(substr($bytes, 0, 8))->toBe("\x89PNG\r\n\x1a\n");

        $image = decodePng($bytes);
        expect([imagesx($image), imagesy($image)])->toBe([$size, $size]);
    }
});

it('draws a monogram on the theme color when no logo exists', function () {
    app(PwaSettings::class)->fill(['theme_color' => '#336699', 'icon_background_color' => null])->save();

    $image = decodePng(app(IconRenderer::class)->render('maskable-512.png'));

    // Maskable ikon dolu zemindir: köşe dahil her piksel zemin rengi.
    expect(pixelAt($image, 0, 0))->toBe([0x33, 0x66, 0x99, 0])
        ->and(pixelAt($image, 511, 511))->toBe([0x33, 0x66, 0x99, 0]);

    // "any" ikonun köşeleri şeffaf (yuvarlatılmış kare).
    expect(pixelAt(decodePng(app(IconRenderer::class)->render('icon-512.png')), 0, 0)[3])->toBe(127);
});

it('derives the monogram from the brand name and handles Turkish capitals', function (string $brand, string $expected) {
    app(GeneralSettings::class)->fill(['brand_name' => $brand])->save();

    expect(app(IconRenderer::class)->monogram())->toBe($expected);
})->with([
    ['Özkan', 'Ö'],
    ['istanbul', 'I'],
    ['İzmir', 'İ'],
    ['şirket', 'Ş'],
    ['Ğaziantep', 'Ğ'],
    ['Çorum', 'Ç'],
    ['Üsküdar', 'Ü'],
]);

it('draws the Turkish capitals missing from the font as base letter plus mark', function (string $letter, string $base) {
    app(PwaSettings::class)->fill(['theme_color' => '#ffffff', 'icon_background_color' => null, 'monogram_text' => $letter])->save();
    $withMark = decodePng(app(IconRenderer::class)->render('maskable-512.png'));

    app(PwaSettings::class)->fill(['monogram_text' => $base])->save();
    $plain = decodePng(app(IconRenderer::class)->render('maskable-512.png'));

    $differs = false;
    for ($x = 0; $x < 512 && ! $differs; $x += 2) {
        for ($y = 0; $y < 512; $y += 2) {
            if (pixelAt($withMark, $x, $y) !== pixelAt($plain, $x, $y)) {
                $differs = true;
                break;
            }
        }
    }

    // İşaret, düz taban harften farklı pikseller üretir; yazı tipinde olmayan harf boş kutu (.notdef) olarak değil çizilir.
    expect($differs)->toBeTrue();
})->with([['İ', 'I'], ['Ğ', 'G'], ['Ş', 'S']]);

it('prefers the explicit monogram text and limits it to two letters', function () {
    app(PwaSettings::class)->fill(['monogram_text' => 'abc'])->save();

    expect(app(IconRenderer::class)->monogram())->toBe('AB');
});

it('uses the uploaded logo, keeps the maskable safe zone and an opaque apple icon', function () {
    app(PwaSettings::class)->fill(['icon_background_color' => '#ffffff'])->save();

    $logo = imagecreatetruecolor(600, 600);
    imagefill($logo, 0, 0, imagecolorallocate($logo, 255, 0, 0));
    $path = sys_get_temp_dir().'/pwa-logo-test.png';
    imagepng($logo, $path);

    PwaAsset::instance()->addMedia(new UploadedFile($path, 'logo.png', 'image/png', null, true))->toMediaCollection(PwaAsset::COLLECTION_ICON);

    $renderer = app(IconRenderer::class);
    $maskable = decodePng($renderer->render('maskable-512.png'));

    // Merkez logo (kırmızı), köşe zemin (beyaz): logo güvenli bölgede (tuvalin %58'i) kalır.
    expect(pixelAt($maskable, 256, 256))->toBe([255, 0, 0, 0])
        ->and(pixelAt($maskable, 20, 20))->toBe([255, 255, 255, 0])
        ->and(pixelAt($maskable, 256 - 140, 256))->toBe([255, 0, 0, 0])
        ->and(pixelAt($maskable, 256 - 160, 256))->toBe([255, 255, 255, 0]);

    $apple = decodePng($renderer->render('apple-touch-icon.png'));

    for ($x = 0; $x < 180; $x += 9) {
        for ($y = 0; $y < 180; $y += 9) {
            expect(pixelAt($apple, $x, $y)[3])->toBe(0);
        }
    }
});

it('falls back to the monogram when the logo is corrupt', function () {
    $path = sys_get_temp_dir().'/pwa-broken.png';
    // Başlığı sağlam ama gövdesi yarım kalmış PNG.
    $valid = imagecreatetruecolor(200, 200);
    ob_start();
    imagepng($valid);
    $bytes = (string) ob_get_clean();
    file_put_contents($path, substr($bytes, 0, (int) (strlen($bytes) * 0.6)));

    PwaAsset::instance()->addMedia(new UploadedFile($path, 'broken.png', 'image/png', null, true))
        ->toMediaCollection(PwaAsset::COLLECTION_ICON);

    expect(substr(app(IconRenderer::class)->render('icon-192.png'), 1, 3))->toBe('PNG');
});

it('builds a multi-size ico', function () {
    $ico = app(IconRenderer::class)->render(IconSet::FAVICON_ICO);

    $header = unpack('vreserved/vtype/vcount', $ico);

    expect($header)->toBe(['reserved' => 0, 'type' => 1, 'count' => 3]);
});

it('serves versioned icons as immutable and rejects unknown names', function () {
    $version = app(BuildFingerprint::class)->iconVersion();

    $response = $this->get(route('pwa.icon', ['version' => $version, 'name' => 'icon-192.png']))->assertOk();

    expect($response->headers->get('Content-Type'))->toBe('image/png')
        ->and($response->headers->get('Cache-Control'))->toContain('immutable')->toContain('max-age=31536000')
        ->and($response->headers->getCookies())->toBeEmpty();

    $this->get(route('pwa.icon', ['version' => $version, 'name' => 'secret.png']))->assertNotFound();

    // Güncel olmayan sürüm "değişmez" olarak sunulmaz: 404.
    $this->get(route('pwa.icon', ['version' => 'aaaaaaaaaaaa', 'name' => 'icon-192.png']))->assertNotFound();
    $this->get(route('pwa.splash', ['version' => 'aaaaaaaaaaaa', 'width' => 1170, 'height' => 2532]))->assertNotFound();
    $this->get('/pwa/icons/not-a-version/icon-192.png')->assertNotFound();
});

it('serves the root favicon and apple touch icons', function () {
    $this->get('/favicon.ico')->assertOk()->assertHeader('Content-Type', 'image/x-icon');
    $this->get('/apple-touch-icon.png')->assertOk()->assertHeader('Content-Type', 'image/png');
    $this->get('/apple-touch-icon-precomposed.png')->assertOk();
});

it('changes the icon version when icon settings change', function () {
    $before = app(BuildFingerprint::class)->iconVersion();

    app(PwaSettings::class)->fill(['theme_color' => '#123456'])->save();

    expect(app(BuildFingerprint::class)->iconVersion())->not->toBe($before);
});

it('writes icons atomically and prunes stale versions', function () {
    $store = app(IconStore::class);
    $path = $store->path('icon-192.png');

    expect(is_file($path))->toBeTrue()
        ->and(glob(dirname($path).'/.tmp*'))->toBe([]);

    $stale = storage_path('app/'.config('pwa.icon_directory').'/aaaaaaaaaaaa');
    File::ensureDirectoryExists($stale);

    expect($store->prune())->toBe(1)->and(is_dir($stale))->toBeFalse();
});

it('regenerates the full set via the artisan command', function () {
    $this->artisan('pwa:icons', ['--prune' => true])->assertSuccessful();

    $directory = dirname(app(IconStore::class)->path('icon-192.png'));

    expect(glob($directory.'/*'))->toHaveCount(count(IconSet::all()) + 1);
});

it('serves splash images only for known device sizes', function () {
    $version = app(BuildFingerprint::class)->iconVersion();

    $this->get(route('pwa.splash', ['version' => $version, 'width' => 1170, 'height' => 2532]))->assertOk()->assertHeader('Content-Type', 'image/png');
    $this->get(route('pwa.splash', ['version' => $version, 'width' => 1234, 'height' => 999]))->assertNotFound();
});

it('rejects a logo whose pixel area exceeds the limit and falls back to the monogram', function () {
    config(['pwa.source_max_pixels' => 100]);

    $logo = imagecreatetruecolor(50, 50);
    imagefill($logo, 0, 0, imagecolorallocate($logo, 255, 0, 0));
    $path = sys_get_temp_dir().'/pwa-big-logo.png';
    imagepng($logo, $path);

    PwaAsset::instance()->addMedia(new UploadedFile($path, 'logo.png', 'image/png', null, true))->toMediaCollection(PwaAsset::COLLECTION_ICON);

    $image = decodePng(app(IconRenderer::class)->render('maskable-512.png'));

    // Logo kullanılsaydı merkez kırmızı olurdu; reddedildiği için monogram zemini/harfi vardır.
    expect(pixelAt($image, 256, 256))->not->toBe([255, 0, 0, 0]);
});

it('caches a failed generation negatively and answers 503 without retrying the heavy work', function () {
    $store = app(IconStore::class);
    $attempt = function () use ($store): ?int {
        try {
            $store->path('icon-192.png');
        } catch (ServiceUnavailableHttpException $exception) {
            return $exception->getStatusCode();
        }

        return null;
    };

    // Eksik yazı tipi monogram çizimini (dolayısıyla üretimi) başarısız kılar.
    config(['pwa.font' => 'pwa/fonts/missing.ttf']);
    expect($attempt())->toBe(503);

    // Sorun giderilse bile kısa süre yeniden denenmez; negatif önbellek süresince 503 sürer.
    config(['pwa.font' => 'pwa/fonts/InstrumentSans-SemiBold.ttf']);
    expect($attempt())->toBe(503);

    Cache::flush();
    expect($attempt())->toBeNull();
});
