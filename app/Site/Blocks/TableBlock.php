<?php

namespace App\Site\Blocks;

/** Basit tablo: başlık satırı + satırlar. */
final class TableBlock extends Block
{
    public function icon(): string
    {
        return 'heroicon-o-table-cells';
    }

    protected function fields(): array
    {
        return [
            BlockField::text('caption', max: 160),
            BlockField::stringList('header', required: true, max: 8, itemMax: 80),
            BlockField::repeater('rows', [BlockField::stringList('cells', required: true, max: 8, itemMax: 200)], min: 1, max: 50),
        ];
    }
}
