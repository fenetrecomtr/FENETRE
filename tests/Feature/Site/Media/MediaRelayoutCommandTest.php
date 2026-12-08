<?php

use App\Filament\Resources\Cms\Media\MediaUploader;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/*
| `site:media-relayout`: eski kimlik klasörlerindeki medyayı klasör haritasına taşır; varsayılan kuru çalıştırma,
| `--apply` ile uygular, tekrar çalıştırmada değişiklik yapmaz.
*/

beforeEach(fn () => Storage::fake(config('media-library.disk_name')));

/** Eski düzenin kaydını kurar: klasörsüz özel özellik ve kimlik klasöründe dosya (`{id}/{ad}`). */
function legacyMedia(string $name, string $collection = 'cms-pages'): Media
{
    $media = app(MediaUploader::class)->owner()->addMediaFromString('bytes-'.$name)->usingFileName($name)->toMediaCollection($collection);
    $disk = Storage::disk(config('media-library.disk_name'));
    $legacy = $media->getKey().'/'.$media->file_name;

    $disk->move($media->getPathRelativeToRoot(), $legacy);
    $properties = $media->custom_properties;
    unset($properties['folder']);
    DB::table('media')->where('id', $media->getKey())->update(['custom_properties' => json_encode($properties ?: new stdClass)]);

    return $media->fresh();
}

it('only prints the plan by default and changes nothing', function () {
    $media = legacyMedia('home-hero.svg');
    $disk = Storage::disk(config('media-library.disk_name'));

    $this->artisan('site:media-relayout')
        ->expectsOutputToContain($media->getKey().'/home-hero.svg')
        ->assertSuccessful();

    expect($disk->exists($media->getKey().'/home-hero.svg'))->toBeTrue()
        ->and($media->fresh()->getCustomProperty('folder'))->toBeNull();
});

it('moves files into the folder map and updates records with --apply', function () {
    $media = legacyMedia('home-hero.svg');
    $post = legacyMedia('cover.svg', 'cms-posts');
    $disk = Storage::disk(config('media-library.disk_name'));

    $this->artisan('site:media-relayout --apply')->assertSuccessful();

    expect($disk->exists('genel/home-hero.svg'))->toBeTrue()
        ->and($disk->exists('blog/cover.svg'))->toBeTrue()
        ->and($disk->exists($media->getKey().'/home-hero.svg'))->toBeFalse()
        ->and($disk->directoryExists((string) $media->getKey()))->toBeFalse()
        ->and($media->fresh()->getCustomProperty('folder'))->toBe('genel')
        ->and($media->fresh()->getUrl())->toContain('/genel/home-hero.svg')
        ->and($post->fresh()->getPathRelativeToRoot())->toBe('blog/cover.svg');
});

it('cleans names and resolves collisions while moving', function () {
    $legacy = legacyMedia('Logo_Büyük.svg');
    $same = legacyMedia('logo.svg');
    $existing = app(MediaUploader::class)->owner()->addMediaFromString('keep')->usingFileName('logo.svg')->toMediaCollection('cms-pages');
    $disk = Storage::disk(config('media-library.disk_name'));

    $this->artisan('site:media-relayout --apply')->assertSuccessful();

    expect($legacy->fresh()->file_name)->toBe('logo-buyuk.svg')
        ->and($same->fresh()->file_name)->toBe('logo-1.svg')
        ->and($disk->get('genel/logo.svg'))->toBe('keep')
        ->and($existing->fresh()->file_name)->toBe('logo.svg');
});

it('is idempotent', function () {
    legacyMedia('a.svg');

    $this->artisan('site:media-relayout --apply')->assertSuccessful();
    $this->artisan('site:media-relayout --apply')->expectsOutputToContain(__('site_media.command.nothing'))->assertSuccessful();
});

it('warns about digit-only names without renaming them', function () {
    legacyMedia('7.svg');

    $this->artisan('site:media-relayout')->expectsOutputToContain(__('site_media.command.meaningless', ['count' => 1]))->assertSuccessful();
});
