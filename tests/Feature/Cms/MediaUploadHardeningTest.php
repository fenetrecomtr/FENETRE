<?php

use App\Filament\Resources\Cms\Media\MediaUploader;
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
