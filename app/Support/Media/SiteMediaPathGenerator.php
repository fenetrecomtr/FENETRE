<?php

namespace App\Support\Media;

use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\PathGenerator\DefaultPathGenerator;

/**
 * Dosyayı kimlik numaralı klasör yerine `MediaFolders` haritasındaki klasöre koyar (`erp-crm/erp-overview.svg`).
 *
 * Klasör, kaydın `folder` özel özelliğinden okunur. Özelliği olmayan kayıtlar (destek ekleri, PWA ikonları ve
 * `site:media-relayout` ile henüz taşınmamış eski kayıtlar) kütüphanenin varsayılan kimlik yolunda kalır; böylece
 * haritaya girmeyen medya etkilenmez. Ek (conversions) ve duyarlı görseller aynı klasörün alt dizinlerindedir;
 * adları kaynak dosya adından türediği ve kaynak adlar klasörde tekil olduğu için çakışmazlar.
 */
final class SiteMediaPathGenerator extends DefaultPathGenerator
{
    protected function getBasePath(Media $media): string
    {
        $folder = $media->getCustomProperty('folder');

        return is_string($folder) && MediaFolders::isValid($folder)
            ? MediaFolders::directory($folder)
            : parent::getBasePath($media);
    }
}
