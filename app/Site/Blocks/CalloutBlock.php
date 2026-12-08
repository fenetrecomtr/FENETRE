<?php

namespace App\Site\Blocks;

/** Bilgi, uyarı ya da ipucu kutusu. */
final class CalloutBlock extends Block
{
    public function icon(): string
    {
        return 'heroicon-o-information-circle';
    }

    protected function fields(): array
    {
        return [
            BlockField::select('variant', ['info', 'warning', 'tip'], default: 'info'),
            BlockField::text('title', max: 120),
            BlockField::textarea('body', required: true, max: 800),
        ];
    }
}
