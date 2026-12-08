<?php

namespace App\Site\Rendering\Sections\Content;

use App\Site\Rendering\Sections\Content\Support\ContentMapper;
use App\Site\Rendering\Sections\Content\Support\ContentMedia;
use App\Site\Rendering\SiteContext;
use App\Site\Rendering\SiteLinks;

/**
 * `image` bloğu -> ölçülü `<figure>`: zorunlu alternatif metin, isteğe bağlı yazı (`figcaption`) ve bağlantı.
 * Ölçüler biliniyorsa `width`/`height` basılır (yerleşim kayması olmaz); görsel tembel yüklenir.
 */
final class ImageSection extends ContentMapper
{
    public function __construct(
        private readonly ContentMedia $media,
        private readonly SiteLinks $links,
    ) {}

    public function key(): string
    {
        return 'image';
    }

    protected function view(): string
    {
        return 'image';
    }

    protected function viewData(array $data, SiteContext $context): ?array
    {
        $image = $this->media->image($data['media'] ?? null);

        if ($image === null) {
            return null;
        }

        return [
            'image' => $image,
            'alt' => $this->text($data, 'alt'),
            'caption' => $this->text($data, 'caption'),
            'link' => $this->links->resolve($this->text($data, 'link') ?: null, $context->locale),
        ];
    }
}
