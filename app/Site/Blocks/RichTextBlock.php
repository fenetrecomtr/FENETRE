<?php

namespace App\Site\Blocks;

/** Serbest metin: başlık (H2-H4), liste, bağlantı, tablo, alıntı. Çıktı yazma anında temizlenir. */
final class RichTextBlock extends Block
{
    public function icon(): string
    {
        return 'heroicon-o-document-text';
    }

    protected function fields(): array
    {
        return [
            BlockField::richText('body', required: true),
        ];
    }
}
