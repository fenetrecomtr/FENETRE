<?php

use App\Filament\Resources\Cms\Media\MediaUploader;
use App\Models\Cms\Screenshot;
use App\Support\Media\MediaFolders;
use App\Support\Media\SiteMediaPathGenerator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
| Klasör haritası: tek kaynak, en çok iki seviye, koleksiyon eşlemesi ve dosyanın haritadaki klasöre yazılması.
*/

beforeEach(fn () => Storage::fake(config('media-library.disk_name')));

it('maps every library collection to a folder of the map', function () {
    expect(array_keys(MediaFolders::COLLECTIONS))->toEqualCanonicalizing(MediaUploader::COLLECTIONS);

    foreach (MediaFolders::COLLECTIONS as $folder) {
        expect(MediaFolders::ALL)->toContain($folder);
    }
});

it('allows at most two levels and only under the blog folder', function () {
    expect(MediaFolders::isValid('genel'))->toBeTrue()
        ->and(MediaFolders::isValid('blog/erp-and-crm'))->toBeTrue()
        ->and(MediaFolders::forPost('Erp And Crm'))->toBe('blog/erp-and-crm')
        ->and(MediaFolders::isValid('hizmetler/kurulum'))->toBeFalse()
        ->and(MediaFolders::isValid('blog/a/b'))->toBeFalse()
        ->and(MediaFolders::isValid('blog/../x'))->toBeFalse()
        ->and(MediaFolders::isValid(''))->toBeFalse();
});

it('has a folder label in every supported language', function () {
    foreach (array_keys(config('locales.supported')) as $locale) {
        app()->setLocale($locale);

        foreach (MediaFolders::ALL as $folder) {
            expect(__('site_media.folders.'.$folder))->not->toBe('site_media.folders.'.$folder)->not->toBeEmpty();
        }
    }
});

it('stores an upload in the folder of its collection instead of an id directory', function () {
    $disk = Storage::disk(config('media-library.disk_name'));
    ob_start();
    imagepng(imagecreatetruecolor(8, 8));
    $png = (string) ob_get_clean();

    $media = app(MediaUploader::class)->store(UploadedFile::fake()->createWithContent('Kapak.png', $png), ['tr' => 'a', 'en' => 'a', 'de' => 'a', 'fr' => 'a', 'nl' => 'a'], 'cms-posts', MediaFolders::forPost('safe-updates'));

    expect($media->getCustomProperty('folder'))->toBe('blog/safe-updates')
        ->and($media->getPathRelativeToRoot())->toBe('blog/safe-updates/kapak.png')
        ->and($disk->exists('blog/safe-updates/kapak.png'))->toBeTrue()
        ->and($media->getUrl())->toContain('/blog/safe-updates/kapak.png');
});

it('assigns the collection folder to media added directly to a library collection', function () {
    $screenshot = Screenshot::query()->create(['key' => 'direct', 'area' => 'erp', 'sort_order' => 1, 'is_active' => true]);
    $media = $screenshot->addMediaFromString('svg-bytes')->usingFileName('direct.svg')->toMediaCollection(Screenshot::MEDIA_COLLECTION);

    expect($media->getCustomProperty('folder'))->toBe(MediaFolders::ERP_CRM)
        ->and(Storage::disk(config('media-library.disk_name'))->exists('erp-crm/direct.svg'))->toBeTrue();
});

it('leaves media of unmapped collections on the library id path', function () {
    $owner = app(MediaUploader::class)->owner();
    $media = $owner->addMediaFromString('x')->usingFileName('rapor.pdf')->toMediaCollection('attachments');

    expect($media->getCustomProperty('folder'))->toBeNull()
        ->and($media->getPathRelativeToRoot())->toBe($media->getKey().'/rapor.pdf')
        ->and(app(SiteMediaPathGenerator::class)->getPath($media))->toBe($media->getKey().'/');
});

it('deleting one media does not remove a sibling file in the shared folder', function () {
    $disk = Storage::disk(config('media-library.disk_name'));
    $owner = app(MediaUploader::class)->owner();
    $a = $owner->addMediaFromString('a')->usingFileName('a.svg')->toMediaCollection('cms-pages');
    $b = $owner->addMediaFromString('b')->usingFileName('b.svg')->toMediaCollection('cms-pages');

    $a->delete();

    expect($disk->exists('genel/a.svg'))->toBeFalse()->and($disk->exists('genel/b.svg'))->toBeTrue()->and($b->fresh())->not->toBeNull();
});
