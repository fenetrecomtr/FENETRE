<?php

namespace App\Support\Cms;

use App\Filament\Resources\Cms\Media\MediaUploader;
use App\Models\Cms\Screenshot;
use App\Support\Media\FileNamer;
use App\Support\Media\MediaFolders;
use App\Support\Media\UniqueFileName;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Tohum görsellerini (`SeedPlaceholderArt` / `SeedArtScenes` çizimleri) medya kütüphanesine yazar. Dosya anlamlı
 * adıyla ve haritadaki klasörüne (`MediaFolders`) saklanır.
 *
 * Yeniden çalıştırmaya güvenlik "aynı ad" ile değil sabit tohum anahtarıyla (`seed_key`: `klasör/ad`) sağlanır: anahtar
 * kayıtlıysa görsel yeniden eklenmez. Böylece klasörde aynı ada sahip kullanıcı yüklemesi varsa tohum dosyası
 * çakışma kuralıyla (`logo-1.svg`) yazılır, bir sonraki çalıştırmada yine kendi kaydı bulunur.
 *
 * Panel yükleyicisi SVG kabul etmez (betik riski); burada yalnızca kodun kendi ürettiği, betiksiz çizimler eklenir.
 */
final class SeedMedia
{
    public function __construct(private readonly UniqueFileName $names) {}

    /**
     * Site kütüphanesine görsel ekler ve kaydı döndürür.
     *
     * @param  array<string, string>  $alt  Dil => alternatif metin (her desteklenen dil için dolu).
     * @param  string|null  $folder  `MediaFolders` klasörü; verilmezse koleksiyonun varsayılan klasörü.
     */
    public function library(string $fileName, string $svg, string $collection, array $alt, int $width, int $height, ?string $folder = null): Media
    {
        $folder ??= MediaFolders::forCollection($collection) ?? MediaFolders::GENERAL;
        $fileName = FileNamer::clean($fileName);
        $seedKey = $folder.'/'.$fileName;
        $owner = app(MediaUploader::class)->owner();

        // Tohum anahtarı yazılmadan önce eklenmiş (eski düzen) kayıt: aynı koleksiyonda aynı adlı, klasörü atanmamış kayıt.
        $existing = $owner->media()->where('custom_properties->seed_key', $seedKey)->first()
            ?? $owner->media()->where('collection_name', $collection)->where('file_name', $fileName)->whereNull('custom_properties->folder')->first();

        if ($existing instanceof Media) {
            return $existing;
        }

        $stored = $this->names->resolve((string) config('media-library.disk_name'), $folder, $fileName);

        return $owner->addMediaFromString($svg)
            ->usingFileName($stored)
            ->usingName(FileNamer::stem($stored))
            ->withCustomProperties(['alt' => $alt, 'width' => $width, 'height' => $height, 'folder' => $folder, 'seed_key' => $seedKey])
            ->toMediaCollection($collection);
    }

    /** Ekran görüntüsü kaydının görselini yazar (kayıtta görsel yoksa); görsel koleksiyonun klasörüne düşer. */
    public function screenshot(Screenshot $screenshot, string $fileName, string $svg): void
    {
        if ($screenshot->hasMedia(Screenshot::MEDIA_COLLECTION)) {
            return;
        }

        $folder = MediaFolders::forCollection(Screenshot::MEDIA_COLLECTION) ?? MediaFolders::ERP_CRM;
        $stored = $this->names->resolve((string) config('media-library.disk_name'), $folder, $fileName);

        $screenshot->addMediaFromString($svg)
            ->usingFileName($stored)
            ->usingName(FileNamer::stem($stored))
            ->withCustomProperties(['width' => SeedPlaceholderArt::SCREEN_WIDTH, 'height' => SeedPlaceholderArt::SCREEN_HEIGHT, 'folder' => $folder])
            ->toMediaCollection(Screenshot::MEDIA_COLLECTION);
    }
}
