<?php

namespace App\Site\Blocks;

/** Tek görsel: alternatif metin ZORUNLUDUR (erişilebilirlik + SEO), isteğe bağlı yazı ve bağlantı. */
final class ImageBlock extends Block
{
    public function icon(): string
    {
        return 'heroicon-o-photo';
    }

    protected function fields(): array
    {
        return [
            BlockField::media('media', required: true),
            BlockField::text('alt', required: true, max: 160),
            BlockField::text('caption', max: 200),
            BlockField::url('link'),
        ];
    }
}
