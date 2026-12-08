<?php

namespace App\Site\Blocks;

/** Alıntı ve kaynağı. */
final class QuoteBlock extends Block
{
    public function icon(): string
    {
        return 'heroicon-o-chat-bubble-bottom-center-text';
    }

    protected function fields(): array
    {
        return [
            BlockField::textarea('text', required: true, max: 600),
            BlockField::text('source', max: 160),
        ];
    }
}
