<?php

namespace App\Site\Blocks;

/** Çağrı bandı: başlık, kısa metin ve en çok iki düğme. */
final class CtaBannerBlock extends Block
{
    public function icon(): string
    {
        return 'heroicon-o-megaphone';
    }

    protected function fields(): array
    {
        return [
            BlockField::text('title', required: true, max: 160),
            BlockField::textarea('text', max: 400),
            BlockField::repeater('buttons', [BlockField::text('label', required: true, max: 80), BlockField::url('url', required: true), BlockField::select('style', ['primary', 'secondary'], default: 'primary')], min: 1, max: 2),
        ];
    }
}
