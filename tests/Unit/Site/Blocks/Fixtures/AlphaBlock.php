<?php

namespace Tests\Unit\Site\Blocks\Fixtures;

use App\Site\Blocks\Block;
use App\Site\Blocks\BlockField;

/** Kayıt defteri keşif testi için örnek blok. */
final class AlphaBlock extends Block
{
    public function icon(): string
    {
        return 'heroicon-o-star';
    }

    protected function fields(): array
    {
        return [BlockField::text('title', required: true)];
    }
}
