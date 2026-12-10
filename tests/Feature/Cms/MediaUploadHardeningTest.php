<?php

use App\Support\Media\MediaFolders;
use App\Support\Media\MediaUploader;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake(config('media-library.disk_name')));

/** Alternatif metinleri her dil için doldurur. */
function altTexts(): array
{
    return collect(array_keys(config('locales.supported')))->mapWithKeys(fn (string $locale): array => [$locale => 'Alt '.$locale])->all();
}

/** Gerçek PNG baytları üretir (sahte `image()` yardımcısı büyük harfli uzantıda JPEG üretir). */
function pngBytes(): string
{
    ob_start();
    imagepng(imagecreatetruecolor(40, 40));

    return (string) ob_get_clean();
}

it('stores an image under a clean readable name with a validated extension', function () {
    $media = app(MediaUploader::class)->store(UploadedFile::fake()->createWithContent('Logo Büyük.PNG', pngBytes()), altTexts());

    expect($media->file_name)->toBe('logo-buyuk.png')->and($media->mime_type)->toBe('image/png');
});

it('rejects a real image uploaded under a dangerous or mismatching extension', function (string $name) {
    $file = UploadedFile::fake()->image($name, 40, 40);

    expect(fn () => app(MediaUploader::class)->store($file, altTexts()))
        ->toThrow(InvalidArgumentException::class);
})->with(['shell.php', 'page.html', 'photo.php.png.html', 'archive.svgz', 'noextension']);

it('strips path separators and double extensions from the stored name', function () {
    $media = app(MediaUploader::class)->store(UploadedFile::fake()->image('..\\..\\evil.php.png', 40, 40), altTexts());

    expect($media->file_name)->toBe('evil-php.png');
});

it('stores a document in the documents folder without alternative texts or dimensions', function () {
    $media = app(MediaUploader::class)->store(UploadedFile::fake()->createWithContent('Fiyat Listesi.PDF', '%PDF-1.4 '.str_repeat('x', 2048)), [], MediaFolders::DOCUMENT_COLLECTION);

    expect($media->file_name)->toBe('fiyat-listesi.pdf')
        ->and($media->collection_name)->toBe('cms-downloads')
        ->and($media->getCustomProperty('folder'))->toBe('belgeler')
        ->and($media->getCustomProperty('alt'))->toBe([])
        ->and($media->getCustomProperty('width'))->toBeNull();
});

it('rejects scripts, markup and images as documents and documents as images', function () {
    $uploader = app(MediaUploader::class);

    foreach (['shell.php' => '<?php echo 1;', 'page.html' => '<html><script>alert(1)</script></html>', 'drawing.svg' => '<svg xmlns="http://www.w3.org/2000/svg"></svg>'] as $name => $content) {
        expect(fn () => $uploader->store(UploadedFile::fake()->createWithContent($name, $content), [], MediaFolders::DOCUMENT_COLLECTION))->toThrow(InvalidArgumentException::class);
    }

    expect(fn () => $uploader->store(UploadedFile::fake()->createWithContent('kapak.png', pngBytes()), [], MediaFolders::DOCUMENT_COLLECTION))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $uploader->store(UploadedFile::fake()->createWithContent('liste.pdf', '%PDF-1.4 '.str_repeat('x', 2048)), altTexts()))->toThrow(InvalidArgumentException::class);
});
