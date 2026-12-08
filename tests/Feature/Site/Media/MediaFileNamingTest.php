<?php

use App\Filament\Resources\Cms\Media\MediaUploader;
use App\Support\Cms\SeedMedia;
use App\Support\Media\FileNamer;
use App\Support\Media\MediaFolders;
use App\Support\Media\UniqueFileName;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
| Çakışma kuralı: aynı klasörde aynı ada sahip yükleme mevcut dosyayı ezmez, ad `logo.webp` -> `logo-1.webp` olur.
*/

beforeEach(fn () => Storage::fake(config('media-library.disk_name')));

/** Gerçek PNG baytlarıyla sahte yükleme (uzantı verilen addan gelir). */
function namedPng(string $name): UploadedFile
{
    ob_start();
    imagepng(imagecreatetruecolor(8, 8));

    return UploadedFile::fake()->createWithContent($name, (string) ob_get_clean());
}

/** Tüm dillerde dolu alternatif metin. */
function namedAlt(): array
{
    return collect(array_keys(config('locales.supported')))->mapWithKeys(fn (string $locale): array => [$locale => 'Alt '.$locale])->all();
}

it('cleans names to lowercase hyphenated safe names without generating random ones', function (string $input, string $expected) {
    expect(FileNamer::clean($input))->toBe($expected);
})->with([
    ['Logo Büyük.PNG', 'logo-buyuk.png'],
    ['..\\..\\evil.php.png', 'evil-php.png'],
    ['Hero_Görsel  2.WEBP', 'hero-gorsel-2.webp'],
    ['---.jpg', 'file.jpg'],
    ['plain', 'plain'],
]);

it('gives the same name three times as x, x-1, x-2 through the panel uploader', function () {
    $uploader = app(MediaUploader::class);

    $names = collect(range(1, 3))->map(fn () => $uploader->store(namedPng('Logo.png'), namedAlt())->file_name)->all();

    expect($names)->toBe(['logo.png', 'logo-1.png', 'logo-2.png']);

    foreach ($names as $name) {
        expect(Storage::disk(config('media-library.disk_name'))->exists('genel/'.$name))->toBeTrue();
    }
});

it('keeps both files when a duplicate is uploaded and never overwrites the first', function () {
    $uploader = app(MediaUploader::class);
    $first = $uploader->store(namedPng('logo.png'), namedAlt());
    $uploader->store(namedPng('logo.png'), namedAlt());

    $disk = Storage::disk(config('media-library.disk_name'));
    $firstBytes = $disk->get('genel/logo.png');

    $uploader->store(namedPng('logo.png'), namedAlt());

    expect($disk->get('genel/logo.png'))->toBe($firstBytes)->and($first->fresh()->file_name)->toBe('logo.png');
});

it('does not collide across folders', function () {
    $uploader = app(MediaUploader::class);

    expect($uploader->store(namedPng('logo.png'), namedAlt(), 'cms-pages')->file_name)->toBe('logo.png')
        ->and($uploader->store(namedPng('logo.png'), namedAlt(), 'site-brand')->file_name)->toBe('logo.png')
        ->and($uploader->store(namedPng('logo.png'), namedAlt(), 'cms-pages', MediaFolders::SERVICES)->file_name)->toBe('logo.png');
});

it('treats a different extension as a separate file and puts the counter before the extension', function () {
    $names = app(UniqueFileName::class);
    Storage::disk(config('media-library.disk_name'))->put('genel/logo.webp', 'x');

    expect($names->resolve(config('media-library.disk_name'), 'genel', 'logo.svg'))->toBe('logo.svg')
        ->and($names->resolve(config('media-library.disk_name'), 'genel', 'LOGO.WEBP'))->toBe('logo-1.webp');
});

it('fills the first free number when a gap exists', function () {
    $disk = config('media-library.disk_name');
    Storage::disk($disk)->put('genel/x.webp', 'x');
    Storage::disk($disk)->put('genel/x-2.webp', 'x');

    expect(app(UniqueFileName::class)->resolve($disk, 'genel', 'x.webp'))->toBe('x-1.webp');
});

it('writes a seed image beside a user upload with the same name without overwriting it', function () {
    $uploaded = app(MediaUploader::class)->store(namedPng('home-hero.png'), namedAlt(), 'cms-pages', MediaFolders::ERP_CRM);
    $seed = app(SeedMedia::class);

    $first = $seed->library('home-hero.png', 'seed-bytes', 'cms-pages', namedAlt(), 8, 8, MediaFolders::ERP_CRM);
    $again = $seed->library('home-hero.png', 'seed-bytes', 'cms-pages', namedAlt(), 8, 8, MediaFolders::ERP_CRM);

    expect($uploaded->file_name)->toBe('home-hero.png')
        ->and($first->file_name)->toBe('home-hero-1.png')
        ->and($again->getKey())->toBe($first->getKey())
        ->and(Storage::disk(config('media-library.disk_name'))->get('erp-crm/home-hero.png'))->not->toBe('seed-bytes');
});

it('rejects an invalid folder', function (string $folder) {
    expect(fn () => app(MediaUploader::class)->store(namedPng('a.png'), namedAlt(), 'cms-pages', $folder))
        ->toThrow(InvalidArgumentException::class);
})->with(['../etc', 'blog/../x', 'yok', 'blog/a/b', 'genel/alt']);
