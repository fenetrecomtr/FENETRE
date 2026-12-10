<?php

use App\Models\Cms\Screenshot;
use App\Support\Media\MediaUploader;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
| Depolama düzeni: yüklenen dosya özgün adıyla durur; yolun hiçbir parçası rastgele, özet (hash) ya da yalnız sayıdan
| oluşmaz (`1.svg`, `3.webp`, `asdadqwe34214321.webp` yasak). Denetim gerçek depoyu değil sahte diski tarar; böylece
| sonuç ortama değil üretilen yola bağlıdır.
*/

beforeEach(fn () => Storage::fake(config('media-library.disk_name')));

/** Yol parçası yalnız sayı, uzun özet ya da harf+rakam karışık uzun rastgele gövde ise üretilmiş sayılır. */
function looksGenerated(string $stem): bool
{
    return preg_match('/^(?:\d+|[0-9a-f]{24,})$/i', $stem) === 1
        || preg_match('/^(?=[a-z0-9]*\d)(?=[a-z0-9]*[a-z])[a-z0-9]{12,}$/i', $stem) === 1;
}

it('recognises the forbidden naming shapes', function (string $stem, bool $generated) {
    expect(looksGenerated($stem))->toBe($generated);
})->with([
    ['1', true],
    ['asdadqwe34214321', true],
    ['9f86d081884c7d659a2feaa0c55ad015a3bf4f1b2b0b822cd15d6c15b0f00a08', true],
    ['logo', false],
    ['kapak-gorseli', false],
    ['direct', false],
    ['logo-2024', false],
]);

it('keeps the original file name in every path part of uploaded and seeded media', function () {
    $disk = Storage::disk(config('media-library.disk_name'));
    ob_start();
    imagepng(imagecreatetruecolor(8, 8));
    $png = (string) ob_get_clean();

    app(MediaUploader::class)->store(UploadedFile::fake()->createWithContent('Kapak.png', $png), ['tr' => 'a', 'en' => 'a', 'de' => 'a', 'fr' => 'a', 'nl' => 'a'], 'cms-posts', 'blog/safe-updates');
    Screenshot::query()->create(['key' => 'direct', 'area' => 'erp', 'sort_order' => 1, 'is_active' => true])
        ->addMediaFromString('svg-bytes')->usingFileName('direct.svg')->toMediaCollection(Screenshot::MEDIA_COLLECTION);

    $files = $disk->allFiles();

    expect($files)->toContain('blog/safe-updates/kapak.png')->toContain('erp-crm/direct.svg');

    foreach ($files as $path) {
        foreach (explode('/', $path) as $part) {
            expect(looksGenerated(pathinfo($part, PATHINFO_FILENAME)))->toBeFalse("{$path} bir üretilmiş ad parçası içeriyor");
        }
    }
});
