<?php

namespace App\Services\Search\Panel;

use App\Services\Search\SearchEntityType;

/**
 * Palette gösterilecek tek arama sonucu. Kimlik YALNIZ `public_id`'dir (iç `id` hiçbir yerde yoktur); `url`
 * sunucuda kayıt yüklendikten ve görüntüleme izni doğrulandıktan sonra üretilir.
 */
final readonly class SearchHit
{
    public function __construct(
        public SearchEntityType $type,
        public string $publicId,
        public string $title,
        public ?string $subtitle,
        public string $url,
    ) {}
}
