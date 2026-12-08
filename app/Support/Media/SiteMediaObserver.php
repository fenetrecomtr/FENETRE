<?php

namespace App\Support\Media;

use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\MediaCollections\Models\Observers\MediaObserver;

/**
 * Site kütüphanesi koleksiyonlarına eklenen her yeni medyaya, kayıt oluşturulurken klasörünü yazar; böylece
 * `addMedia()` ile doğrudan eklenen dosya da kimlik numaralı klasöre değil haritadaki klasöre düşer.
 * Koleksiyonu haritada olmayan medya (destek ekleri, PWA ikonları) değişmez.
 */
final class SiteMediaObserver extends MediaObserver
{
    public function creating(Media $media): void
    {
        parent::creating($media);

        $folder = MediaFolders::forCollection((string) $media->collection_name);

        if ($folder !== null && ! is_string($media->getCustomProperty('folder'))) {
            $media->setCustomProperty('folder', $folder);
        }
    }
}
